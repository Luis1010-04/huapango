<?php

declare(strict_types=1);

namespace App\Actions\Inscripcion;

use App\Actions\Bitacora\RegistrarEnBitacora;
use App\Domain\Inscripcion\Aviso;
use App\Domain\Inscripcion\CalculadoraCategoria;
use App\Domain\Inscripcion\CambioDeCategoria;
use App\Domain\Inscripcion\CategoriaPorEdad;
use App\Domain\Inscripcion\ResultadoCategoria;
use App\Enums\AvisoInscripcion;
use App\Enums\EstadoInscripcion;
use App\Enums\EstadoPareja;
use App\Enums\EventoInscripcion;
use App\Enums\OrigenCategoria;
use App\Enums\OrigenEvento;
use App\Enums\OrigenRegistro;
use App\Exceptions\Inscripcion\CategoriaMenorALaCalculada;
use App\Exceptions\Inscripcion\EdadFueraDeRango;
use App\Exceptions\Inscripcion\IdempotenciaEnConflicto;
use App\Exceptions\Inscripcion\TarjetaNoDisponible;
use App\Models\Categoria;
use App\Models\Concurso;
use App\Models\Estilo;
use App\Models\Integrante;
use App\Models\Pareja;
use App\Models\Tarjeta;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Alta de una pareja en la mesa del capturador (POST /parejas, docs/API.md §4), todo en una
 * transacción:
 *
 * 1. Categoría con la regla del dominio (PrevisualizarPareja): menor de la edad mínima → 422.
 * 2. Categoría manual opcional, con observación obligatoria (RF-INS-08): origen "capturador". Solo puede
 *    subir la categoría; una menor que la calculada → 422 categoria_menor_a_la_calculada (bajarla lo
 *    decide el encargado del evento). Elegir la calculada no cuenta como cambio: origen "sistema" y sin
 *    observación.
 * 3. Tarjeta: la fila se bloquea (FOR UPDATE) para que dos altas con el mismo número se atiendan de
 *    una en una; inexistente, de la reserva central (solo la asigna ENC, RF-INS-14) u ocupada por una
 *    pareja activa → 422 y no se registra nada. Cualquier otro número libre vale, aunque sea del rango
 *    de otra mesa: entonces avisa tarjeta_fuera_de_rango, sin bloquear (RF-INS-13).
 * 4. Folio (GenerarFolio), pareja, sus dos integrantes y la bitácora.
 *
 * Con Idempotency-Key, la misma clave del mismo capturador con los mismos datos devuelve la pareja ya
 * registrada sin crear otra; con otros datos, 409. Los avisos se calculan igual en los dos casos.
 */
final class RegistrarPareja
{
    /** unique_violation de PostgreSQL. */
    private const SQLSTATE_VIOLACION_DE_UNICIDAD = '23505';

    public function __construct(
        private readonly PrevisualizarPareja $previsualizarPareja,
        private readonly GenerarFolio $generarFolio,
        private readonly RegistrarEnBitacora $bitacora,
    ) {}

    /**
     * @throws AuthorizationException si el usuario no tiene mesa
     * @throws EdadFueraDeRango
     * @throws CategoriaMenorALaCalculada
     * @throws TarjetaNoDisponible
     * @throws IdempotenciaEnConflicto
     */
    public function handle(User $capturador, DatosAltaPareja $datos, ?string $idempotencyKey, ?string $ip, ?string $dispositivo): ParejaRegistrada
    {
        return DB::transaction(function () use ($capturador, $datos, $idempotencyKey, $ip, $dispositivo): ParejaRegistrada {
            // La mesa, el concurso y las categorías activas se leen una sola vez (las mismas de la previsualización).
            $contexto = $this->previsualizarPareja->contexto($capturador);

            if ($idempotencyKey !== null) {
                // Dos reintentos simultáneos con la misma clave se atienden de uno en uno.
                DB::select("SELECT pg_advisory_xact_lock(hashtext('alta-pareja:' || ? || ':' || ?))", [$capturador->id, $idempotencyKey]);

                $anterior = Pareja::query()
                    ->where('registrada_por', $capturador->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($anterior !== null) {
                    return $this->repetir($contexto, $anterior, $datos);
                }
            }

            return $this->registrar($capturador, $contexto, $datos, $idempotencyKey, $ip, $dispositivo);
        });
    }

    private function registrar(User $capturador, ContextoDeCaptura $contexto, DatosAltaPareja $datos, ?string $idempotencyKey, ?string $ip, ?string $dispositivo): ParejaRegistrada
    {
        [$integrante1, $integrante2] = $datos->integrantes;
        $resultado = $this->previsualizarPareja->calcular($contexto, $integrante1->edad, $integrante2->edad);

        $mesa = $contexto->mesa;
        $concurso = $contexto->concurso;
        $categorias = $contexto->categorias;
        $estilo = Estilo::query()
            ->where('concurso_id', $concurso->id)
            ->where('clave', $datos->estilo)
            ->where('activo', true)
            ->firstOrFail();

        $calculada = $this->categoria($categorias->get($resultado->categoria->clave ?? ''));
        $vigente = $datos->categoriaManual === null ? $calculada : $this->categoria($categorias->get($datos->categoriaManual));

        if (CambioDeCategoria::baja(self::porEdad($calculada), self::porEdad($vigente))) {
            throw CategoriaMenorALaCalculada::de($calculada->nombre, $vigente->nombre);
        }

        // Elegir la categoría calculada no es un cambio (RF-INS-08): origen sistema y sin observación.
        $cambioManual = $vigente->id !== $calculada->id;

        $tarjeta = $this->tarjetaLibre($concurso, $datos->numeroTarjeta);

        try {
            $pareja = Pareja::query()->create([
                'concurso_id' => $concurso->id,
                'estilo_id' => $estilo->id,
                'folio' => $this->generarFolio->handle($concurso),
                'tarjeta_id' => $tarjeta->id,
                'mesa_id' => $mesa->id,
                'categoria_id' => $vigente->id,
                'categoria_calculada_id' => $calculada->id,
                'categoria_origen' => $cambioManual ? OrigenCategoria::Capturador : OrigenCategoria::Sistema,
                'categoria_observacion' => $cambioManual ? $datos->categoriaObservacion : null,
                'promedio_edad' => $resultado->promedio,
                'diferencia_edad' => $resultado->diferencia,
                'municipio' => $datos->municipio,
                'grupo' => $datos->grupo,
                'telefono' => $datos->telefono,
                'observaciones' => $datos->observaciones,
                'origen_registro' => OrigenRegistro::Mesa,
                'estado_inscripcion' => EstadoInscripcion::Registrada,
                'estado' => EstadoPareja::Activa,
                'registrada_por' => $capturador->id,
                'idempotency_key' => $idempotencyKey,
            ]);
        } catch (QueryException $e) {
            // Defensa: el índice único parcial de la tarjeta activa ganó a otra alta simultánea.
            if (self::violaUnicidad($e, 'parejas_tarjeta_activa_unique')) {
                throw TarjetaNoDisponible::ocupada($datos->numeroTarjeta);
            }

            throw $e;
        }

        foreach ($datos->integrantes as $posicion => $integrante) {
            $categoriaPropia = $resultado->categoriasDeIntegrantes[$posicion];

            Integrante::query()->create([
                'concurso_id' => $concurso->id,
                'pareja_id' => $pareja->id,
                'posicion' => $posicion + 1,
                'nombres' => $integrante->nombres,
                'apellido_paterno' => $integrante->apellidoPaterno,
                'apellido_materno' => $integrante->apellidoMaterno,
                'edad' => $integrante->edad,
                'categoria_edad_id' => $this->categoria($categorias->get($categoriaPropia->clave ?? ''))->id,
                'doc_acta' => $integrante->docActa,
                'doc_curp' => $integrante->docCurp,
                'doc_ine' => $integrante->docIne,
                'doc_foto' => $integrante->docFoto,
                'doc_hoja_preregistro' => $integrante->docHojaPreregistro,
                'firma_tutor' => $integrante->firmaTutor,
            ]);
        }

        $this->bitacora->handle(
            accion: EventoInscripcion::ParejaRegistrada->value,
            entidad: 'parejas',
            entidadId: $pareja->id,
            usuario: $capturador,
            despues: [
                'folio' => $pareja->folio,
                'numero_tarjeta' => $tarjeta->numero,
                'estilo' => $estilo->clave,
                'categoria' => $vigente->clave,
                'categoria_calculada' => $calculada->clave,
                'categoria_origen' => $pareja->categoria_origen->value,
                'estado_inscripcion' => EstadoInscripcion::Registrada->value,
            ],
            motivo: $pareja->categoria_observacion,
            ip: $ip,
            dispositivo: $dispositivo,
            concursoId: $concurso->id,
            origen: OrigenEvento::Api,
        );

        return new ParejaRegistrada($this->conRelaciones($pareja), $this->avisos($contexto, $pareja, $resultado), repetida: false);
    }

    /**
     * La misma clave con los mismos datos devuelve la pareja ya registrada; con otros datos, 409.
     */
    private function repetir(ContextoDeCaptura $contexto, Pareja $anterior, DatosAltaPareja $datos): ParejaRegistrada
    {
        $anterior = $this->conRelaciones($anterior);

        if ($this->datosGuardados($anterior) !== $this->datosRecibidos($datos, $anterior->categoriaCalculada?->clave)) {
            throw new IdempotenciaEnConflicto;
        }

        [$integrante1, $integrante2] = $datos->integrantes;
        $resultado = $this->previsualizarPareja->calcular($contexto, $integrante1->edad, $integrante2->edad);

        return new ParejaRegistrada($anterior, $this->avisos($contexto, $anterior, $resultado), repetida: true);
    }

    /**
     * La tarjeta del número, bloqueada, si existe en el concurso, no es de la reserva central y ninguna
     * pareja activa la tiene. Puede ser del rango de cualquier mesa. La reserva la decide el rango del
     * concurso (Concurso::esDeReserva), no el mesa_id de la tarjeta, que puede haber quedado de un rango
     * anterior.
     *
     * @throws TarjetaNoDisponible
     */
    private function tarjetaLibre(Concurso $concurso, int $numero): Tarjeta
    {
        $tarjeta = Tarjeta::query()
            ->where('concurso_id', $concurso->id)
            ->where('numero', $numero)
            ->lockForUpdate()
            ->first();

        if ($tarjeta === null) {
            throw TarjetaNoDisponible::inexistente($numero);
        }

        if ($concurso->esDeReserva($numero)) {
            throw TarjetaNoDisponible::deReserva($numero);
        }

        $ocupada = Pareja::query()
            ->where('tarjeta_id', $tarjeta->id)
            ->where('estado', EstadoPareja::Activa)
            ->exists();

        if ($ocupada) {
            throw TarjetaNoDisponible::ocupada($numero);
        }

        return $tarjeta;
    }

    /**
     * Avisos de la pareja ya guardada: los de la categoría, la tarjeta que no es del rango de la mesa
     * del capturador, los dos integrantes que se llaman igual entre sí y cada integrante que se llama
     * igual que otro de una pareja activa del concurso (cualquier mesa), uno por integrante y con su
     * posición. categoria_distinta_a_mesa compara la mesa con la categoría registrada (la que
     * eligió el capturador, si la cambió), no con la calculada (RF-INS-07).
     *
     * @return list<Aviso>
     */
    private function avisos(ContextoDeCaptura $contexto, Pareja $pareja, ResultadoCategoria $resultado): array
    {
        $pareja = $this->conRelaciones($pareja);
        $avisos = array_values(array_filter(
            $resultado->avisos,
            static fn (Aviso $aviso): bool => $aviso->codigo !== AvisoInscripcion::CategoriaDistintaAMesa,
        ));

        $avisoDeMesa = $pareja->categoria === null
            ? null
            : CalculadoraCategoria::avisoDeMesa(self::porEdad($pareja->categoria), $contexto->mesa->categoria->clave);
        if ($avisoDeMesa !== null) {
            $avisos[] = $avisoDeMesa;
        }

        $avisoDeTarjeta = $pareja->tarjeta === null ? null : $this->previsualizarPareja->avisoDeTarjeta($contexto, $pareja->tarjeta);
        if ($avisoDeTarjeta !== null) {
            $avisos[] = $avisoDeTarjeta;
        }

        $nombres = $pareja->integrantes->map(static fn (Integrante $integrante): string => $integrante->nombreCompleto())->all();
        $avisoDeRepetidos = count($nombres) === 2 ? $this->previsualizarPareja->avisoDeIntegrantesRepetidos(...$nombres) : null;
        if ($avisoDeRepetidos !== null) {
            $avisos[] = $avisoDeRepetidos;
        }

        foreach ($pareja->integrantes as $integrante) {
            $duplicado = Integrante::query()
                ->where('concurso_id', $pareja->concurso_id)
                ->where('pareja_id', '<>', $pareja->id)
                ->where('nombre_norm', $integrante->nombre_norm)
                ->whereHas('pareja', static fn ($pareja) => $pareja->where('estado', EstadoPareja::Activa))
                ->exists();

            if ($duplicado) {
                $avisos[] = new Aviso(
                    AvisoInscripcion::NombreDuplicado,
                    "El integrante {$integrante->posicion} ({$integrante->nombreCompleto()}) ya está inscrito en otra pareja; revisa que no sea la misma persona.",
                );
            }
        }

        return $avisos;
    }

    private function conRelaciones(Pareja $pareja): Pareja
    {
        return $pareja->loadMissing(['estilo', 'categoria', 'categoriaCalculada', 'tarjeta', 'mesa', 'integrantes.categoriaEdad']);
    }

    /**
     * @return array<string, mixed>
     */
    private function datosGuardados(Pareja $pareja): array
    {
        $manual = $pareja->categoria_origen === OrigenCategoria::Capturador;

        return [
            'estilo' => $pareja->estilo?->clave,
            'numero_tarjeta' => $pareja->tarjeta?->numero,
            'municipio' => $pareja->municipio,
            'grupo' => $pareja->grupo,
            'telefono' => $pareja->telefono,
            'observaciones' => $pareja->observaciones,
            'categoria_manual' => $manual ? $pareja->categoria?->clave : null,
            'categoria_observacion' => $manual ? $pareja->categoria_observacion : null,
            'integrantes' => $pareja->integrantes->sortBy('posicion')->map(static fn (Integrante $integrante): array => [
                $integrante->nombres, $integrante->apellido_paterno, $integrante->apellido_materno, $integrante->edad,
                $integrante->doc_acta, $integrante->doc_curp, $integrante->doc_ine, $integrante->doc_foto,
                $integrante->doc_hoja_preregistro, $integrante->firma_tutor,
            ])->values()->all(),
        ];
    }

    /**
     * Los datos del cuerpo como se guardarían. Una categoria_manual igual a la calculada no es un cambio:
     * se compara como si no hubiera venido.
     *
     * @return array<string, mixed>
     */
    private function datosRecibidos(DatosAltaPareja $datos, ?string $categoriaCalculada): array
    {
        $categoriaManual = $datos->categoriaManual === $categoriaCalculada ? null : $datos->categoriaManual;

        return [
            'estilo' => $datos->estilo,
            'numero_tarjeta' => $datos->numeroTarjeta,
            'municipio' => $datos->municipio,
            'grupo' => $datos->grupo,
            'telefono' => $datos->telefono,
            'observaciones' => $datos->observaciones,
            'categoria_manual' => $categoriaManual,
            'categoria_observacion' => $categoriaManual === null ? null : $datos->categoriaObservacion,
            'integrantes' => array_map(static fn (DatosIntegrante $integrante): array => [
                $integrante->nombres, $integrante->apellidoPaterno, $integrante->apellidoMaterno, $integrante->edad,
                $integrante->docActa, $integrante->docCurp, $integrante->docIne, $integrante->docFoto,
                $integrante->docHojaPreregistro, $integrante->firmaTutor,
            ], $datos->integrantes),
        ];
    }

    /**
     * Si la base rechazó la sentencia por la restricción única $restriccion: SQLSTATE 23505 y ese nombre.
     *
     * PDO no entrega el nombre de la restricción como un campo aparte, así que se lee del mensaje del
     * servidor (errorInfo[2]), donde PostgreSQL lo escribe entre comillas ("…" en inglés, «…» en
     * español). Nunca del mensaje de la excepción: Laravel le agrega el SQL con los datos enviados, que
     * pueden contener cualquier texto.
     */
    private static function violaUnicidad(QueryException $e, string $restriccion): bool
    {
        $sqlstate = $e->errorInfo[0] ?? null;
        $mensaje = $e->errorInfo[2] ?? null;

        return $sqlstate === self::SQLSTATE_VIOLACION_DE_UNICIDAD
            && is_string($mensaje)
            && preg_match('/["«]'.preg_quote($restriccion, '/').'["»]/u', $mensaje) === 1;
    }

    private static function porEdad(Categoria $categoria): CategoriaPorEdad
    {
        return new CategoriaPorEdad($categoria->clave, $categoria->nombre, $categoria->edad_min, $categoria->edad_max);
    }

    /**
     * La validación ya comprobó que la categoría existe y está activa en el concurso; si falta, es un
     * error del sistema.
     */
    private function categoria(?Categoria $categoria): Categoria
    {
        return $categoria ?? throw new LogicException('La categoría calculada o elegida no existe en el concurso.');
    }
}
