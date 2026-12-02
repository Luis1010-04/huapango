<?php

declare(strict_types=1);

namespace App\Actions\Acceso;

use App\Actions\Bitacora\RegistrarEnBitacora;
use App\Domain\Acceso\EstadoDeIntentos;
use App\Enums\EstadoUsuario;
use App\Enums\EventoAcceso;
use App\Enums\MotivoLoginFallido;
use App\Enums\OrigenEvento;
use App\Exceptions\Acceso\AccesoBloqueado;
use App\Exceptions\Acceso\CredencialesInvalidas;
use App\Exceptions\ProblemaHttp;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;

/**
 * Login con usuario + PIN (docs/API.md §3, "Acceso"). Emite un token de Sanctum por dispositivo con
 * las habilidades del rol, y lleva el bloqueo por intentos fallidos (EstadoDeIntentos).
 *
 * Sin enumeración de usuarios: usuario inexistente, usuario inactivo y PIN incorrecto reciben la
 * misma respuesta (401 credenciales_invalidas) en el mismo tiempo mínimo (Timebox), y el usuario
 * inexistente hace el mismo trabajo (verifica el PIN contra un hash señuelo). Los usuarios que no
 * existen también llevan contador y bloqueo, en caché: si no, el 429 revelaría cuáles existen.
 *
 * El contador se escribe en la misma transacción que la bitácora, con la fila del usuario bloqueada
 * (FOR UPDATE): dos intentos simultáneos no pierden la cuenta.
 *
 * Además, cada intento toma al empezar la transacción un bloqueo consultivo por usuario
 * (pg_advisory_xact_lock), exista o no. Así los dos caminos se comportan igual con peticiones
 * simultáneas: se atienden de uno en uno, con el bcrypt (real o señuelo) dentro de la sección
 * crítica, y el tiempo de respuesta no revela si el usuario existe. También vuelve atómico el
 * contador en caché del usuario inexistente: con CACHE_STORE=database se lee y se escribe en la
 * misma transacción.
 */
final class IniciarSesion
{
    /** Días que se recuerda el contador de un usuario que no existe. */
    private const DIAS_CONTADOR_INEXISTENTE = 7;

    public function __construct(
        private readonly RegistrarEnBitacora $bitacora,
    ) {}

    /**
     * @throws CredencialesInvalidas usuario inexistente o inactivo, o PIN incorrecto
     * @throws AccesoBloqueado demasiados intentos fallidos
     */
    public function handle(string $username, string $pin, string $dispositivo, ?string $ip): SesionIniciada
    {
        // Como lo guarda la base (users_username_check): la llave del bloqueo no depende de mayúsculas.
        $username = Str::lower(trim($username));

        return (new Timebox)->call(function (Timebox $timebox) use ($username, $pin, $dispositivo, $ip): SesionIniciada {
            $resultado = DB::transaction(function () use ($username, $pin, $dispositivo, $ip): SesionIniciada|ProblemaHttp {
                // Primero el bloqueo por usuario (exista o no); se suelta al terminar la transacción.
                DB::select("SELECT pg_advisory_xact_lock(hashtext('login:' || ?))", [$username]);

                $ahora = now()->toImmutable();
                $usuario = User::query()->where('username', $username)->lockForUpdate()->first();

                return $usuario === null
                    ? $this->sinUsuario($username, $pin, $ahora, $dispositivo, $ip)
                    : $this->conUsuario($usuario, $pin, $ahora, $dispositivo, $ip);
            });

            // Se lanza después de confirmar la transacción: el contador y la bitácora quedan guardados.
            if ($resultado instanceof ProblemaHttp) {
                throw $resultado;
            }

            $timebox->returnEarly();

            return $resultado;
        }, (int) config('acceso.tiempo_minimo_fallo_ms') * 1000);
    }

    private function conUsuario(User $usuario, string $pin, CarbonImmutable $ahora, string $dispositivo, ?string $ip): SesionIniciada|ProblemaHttp
    {
        $estado = new EstadoDeIntentos($usuario->intentos_fallidos, $usuario->bloqueado_hasta?->toImmutable());

        if ($estado->bloqueadoEn($ahora)) {
            $this->registrarFallo($usuario, MotivoLoginFallido::UsuarioBloqueado, $dispositivo, $ip);

            return new AccesoBloqueado($estado->bloqueadoHasta ?? $ahora, $ahora);
        }

        $pinCorrecto = Hash::check($pin, $usuario->getAuthPassword());
        $activo = $usuario->estado === EstadoUsuario::Activo;

        if (! $pinCorrecto || ! $activo) {
            return $this->fallar($usuario, $estado, $activo ? MotivoLoginFallido::PinIncorrecto : MotivoLoginFallido::UsuarioInactivo, $ahora, $dispositivo, $ip);
        }

        $usuario->intentos_fallidos = 0;
        $usuario->bloqueado_hasta = null;
        $usuario->ultimo_acceso_at = $ahora;
        $usuario->save();

        // Un token por dispositivo: el anterior de ESTE usuario con el mismo nombre deja de servir.
        $usuario->tokens()->where('name', $dispositivo)->delete();
        $nuevo = $usuario->createToken($dispositivo, $usuario->role->habilidades());

        $this->bitacora->handle(
            accion: EventoAcceso::LoginExitoso->value,
            entidad: 'users',
            entidadId: $usuario->id,
            usuario: $usuario,
            ip: $ip,
            dispositivo: $dispositivo,
            origen: OrigenEvento::Api,
        );

        return new SesionIniciada($usuario->withAccessToken($nuevo->accessToken), $nuevo->plainTextToken);
    }

    private function fallar(User $usuario, EstadoDeIntentos $estado, MotivoLoginFallido $motivo, CarbonImmutable $ahora, string $dispositivo, ?string $ip): ProblemaHttp
    {
        $nuevo = $estado->conFallo($ahora, $this->maxIntentos(), $this->minutosDeBloqueo());

        $usuario->intentos_fallidos = $nuevo->intentosFallidos;
        $usuario->bloqueado_hasta = $nuevo->bloqueadoHasta;
        $usuario->save();

        $this->registrarFallo($usuario, $motivo, $dispositivo, $ip, ['intentos_fallidos' => $nuevo->intentosFallidos]);

        if (! $nuevo->bloqueadoEn($ahora)) {
            return new CredencialesInvalidas;
        }

        $this->bitacora->handle(
            accion: EventoAcceso::Bloqueo->value,
            entidad: 'users',
            entidadId: $usuario->id,
            antes: ['bloqueado_hasta' => null],
            despues: [
                'bloqueado_hasta' => $nuevo->bloqueadoHasta?->toIso8601ZuluString(),
                'intentos_fallidos' => $nuevo->intentosFallidos,
            ],
            ip: $ip,
            dispositivo: $dispositivo,
            origen: OrigenEvento::Api,
        );

        return new AccesoBloqueado($nuevo->bloqueadoHasta ?? $ahora, $ahora);
    }

    /**
     * El mismo trabajo y las mismas respuestas que con un usuario real, con el contador en caché.
     * No se guarda el username intentado (podría ser un PIN tecleado en el campo equivocado).
     */
    private function sinUsuario(string $username, string $pin, CarbonImmutable $ahora, string $dispositivo, ?string $ip): ProblemaHttp
    {
        $clave = 'acceso:intentos:'.hash('sha256', $username);
        $estado = $this->estadoEnCache($clave);

        $this->bitacora->handle(
            accion: EventoAcceso::LoginFallido->value,
            entidad: 'users',
            motivo: MotivoLoginFallido::UsuarioInexistente->value,
            ip: $ip,
            dispositivo: $dispositivo,
            origen: OrigenEvento::Api,
        );

        if ($estado->bloqueadoEn($ahora)) {
            return new AccesoBloqueado($estado->bloqueadoHasta ?? $ahora, $ahora);
        }

        Hash::check($pin, $this->hashSenuelo());

        $nuevo = $estado->conFallo($ahora, $this->maxIntentos(), $this->minutosDeBloqueo());
        Cache::put($clave, [
            'intentos_fallidos' => $nuevo->intentosFallidos,
            'bloqueado_hasta' => $nuevo->bloqueadoHasta?->toIso8601ZuluString(),
        ], $ahora->addDays(self::DIAS_CONTADOR_INEXISTENTE));

        return $nuevo->bloqueadoEn($ahora)
            ? new AccesoBloqueado($nuevo->bloqueadoHasta ?? $ahora, $ahora)
            : new CredencialesInvalidas;
    }

    private function estadoEnCache(string $clave): EstadoDeIntentos
    {
        $guardado = Cache::get($clave);

        if (! is_array($guardado)) {
            return new EstadoDeIntentos;
        }

        return new EstadoDeIntentos(
            (int) ($guardado['intentos_fallidos'] ?? 0),
            is_string($guardado['bloqueado_hasta'] ?? null) ? CarbonImmutable::parse($guardado['bloqueado_hasta']) : null,
        );
    }

    /**
     * @param  array<string, mixed>|null  $despues
     */
    private function registrarFallo(User $usuario, MotivoLoginFallido $motivo, string $dispositivo, ?string $ip, ?array $despues = null): void
    {
        $this->bitacora->handle(
            accion: EventoAcceso::LoginFallido->value,
            entidad: 'users',
            entidadId: $usuario->id,
            despues: $despues,
            motivo: $motivo->value,
            ip: $ip,
            dispositivo: $dispositivo,
            origen: OrigenEvento::Api,
        );
    }

    /**
     * Hash de un valor aleatorio, con la configuración de hash vigente, para verificar el PIN de un
     * usuario inexistente. Se calcula una vez y se guarda en caché: calcularlo en cada intento
     * duplicaría el tiempo de ese caso.
     */
    private function hashSenuelo(): string
    {
        $configuracion = hash('sha256', (string) json_encode(config('hashing')));

        return (string) Cache::rememberForever(
            "acceso:hash_senuelo:{$configuracion}",
            static fn (): string => Hash::make(Str::random(40)),
        );
    }

    private function maxIntentos(): int
    {
        return (int) config('acceso.max_intentos');
    }

    private function minutosDeBloqueo(): int
    {
        return (int) config('acceso.bloqueo_minutos');
    }
}
