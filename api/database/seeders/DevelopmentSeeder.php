<?php

namespace Database\Seeders;

use App\Enums\EstadoUsuario;
use App\Enums\Rol;
use App\Models\Concurso;
use App\Models\Mesa;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Usuarios de desarrollo: uno por rol y tres capturadores (uno por mesa). Imprime en consola
 * usuario, rol, mesa, PIN y un token "swagger-dev" para probar en Swagger UI.
 *
 * Salvaguarda: solo corre con APP_ENV=local y SEED_PRINT_CREDENTIALS=true. En cualquier otro
 * caso se niega a ejecutarse (lanza excepción y `db:seed` termina con error).
 *
 * Los PIN son aleatorios en cada corrida (nunca fijos en el código). Idempotente: si los usuarios
 * existen, se les asigna PIN nuevo y se reemplaza su token swagger-dev. Los tokens se guardan con
 * hash, así que solo se ven aquí.
 */
final class DevelopmentSeeder extends Seeder
{
    public const TOKEN = 'swagger-dev';

    /**
     * Usuario, nombre, rol y, para capturadores, la clave de la categoría de su mesa.
     *
     * @var list<array{0: string, 1: string, 2: Rol, 3: string|null}>
     */
    private const USUARIOS = [
        ['admin', 'Administración técnica', Rol::AdministradorTecnico, null],
        ['encargado', 'Encargado de evento', Rol::EncargadoEvento, null],
        ['organizador', 'Organizador de escena', Rol::Organizador, null],
        ['auditor', 'Auditoría', Rol::Auditor, null],
        ['jurado', 'Jurado de prueba', Rol::Jurado, null],
        ['mc', 'Maestro de ceremonia', Rol::MaestroCeremonia, null],
        ['cobrador', 'Caja', Rol::Cobrador, null],
        ['cap-infantil', 'Capturador mesa Infantil', Rol::Capturador, 'infantil'],
        ['cap-juvenil', 'Capturador mesa Juvenil', Rol::Capturador, 'juvenil'],
        ['cap-adulto', 'Capturador mesa Adulto', Rol::Capturador, 'adulto'],
    ];

    public function run(): void
    {
        self::ensureAllowed();

        $mesas = $this->mesasPorCategoria();
        $filas = [];

        foreach (self::USUARIOS as [$username, $nombre, $rol, $categoria]) {
            $mesa = $categoria !== null ? $mesas[$categoria] : null;
            $pin = self::generarPin();

            $user = User::query()->updateOrCreate(['username' => $username], [
                'nombre' => $nombre,
                'password' => $pin,
                'role' => $rol,
                'mesa_id' => $mesa?->id,
                'estado' => EstadoUsuario::Activo,
            ]);

            $user->tokens()->where('name', self::TOKEN)->delete();
            $token = $user->createToken(self::TOKEN, $rol->habilidades())->plainTextToken;

            $filas[] = [$username, $rol->value, $mesa !== null ? $mesa->nombre : '-', $pin, $token];
        }

        $this->command?->warn('Credenciales de desarrollo (solo APP_ENV=local). Los tokens solo se ven ahora.');
        $this->command?->table(['Usuario', 'Rol', 'Mesa', 'PIN', 'Token swagger-dev'], $filas);
    }

    /**
     * Si se cumplen las condiciones para crear usuarios de desarrollo e imprimir sus credenciales.
     */
    public static function permitido(): bool
    {
        return app()->environment('local') && config('seeding.print_credentials') === true;
    }

    /**
     * @throws RuntimeException si no se cumplen APP_ENV=local y SEED_PRINT_CREDENTIALS=true.
     */
    public static function ensureAllowed(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException(sprintf(
                'DevelopmentSeeder se niega a ejecutarse: requiere APP_ENV=local (actual: %s).',
                app()->environment(),
            ));
        }

        if (config('seeding.print_credentials') !== true) {
            throw new RuntimeException(
                'DevelopmentSeeder se niega a ejecutarse: requiere SEED_PRINT_CREDENTIALS=true.',
            );
        }
    }

    /**
     * PIN aleatorio de 6 dígitos (con ceros a la izquierda).
     */
    private static function generarPin(): string
    {
        return str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Mesas del concurso NF27 por clave de categoría; si falta el catálogo, lo siembra.
     *
     * @return array<string, Mesa>
     */
    private function mesasPorCategoria(): array
    {
        $concurso = Concurso::query()->where('clave', CatalogoSeeder::CLAVE_CONCURSO)->first();

        if ($concurso === null) {
            $this->call(CatalogoSeeder::class);
            $concurso = Concurso::query()->where('clave', CatalogoSeeder::CLAVE_CONCURSO)->firstOrFail();
        }

        $mesas = [];
        foreach ($concurso->mesas()->with('categoria')->get() as $mesa) {
            if ($mesa->categoria !== null) {
                $mesas[$mesa->categoria->clave] = $mesa;
            }
        }

        return $mesas;
    }
}
