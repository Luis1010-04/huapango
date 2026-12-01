<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Acceso\DesbloquearUsuario;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Quita el bloqueo por intentos fallidos de un usuario. Desde la raíz: make desbloquear USUARIO=<username>.
 * El endpoint equivalente para ADT/ENC es una tarea posterior.
 */
final class DesbloquearUsuarioCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'usuarios:desbloquear
        {username : Usuario a desbloquear}
        {--motivo= : Motivo que queda en la bitácora}';

    /**
     * @var string
     */
    protected $description = 'Quita el bloqueo por intentos fallidos de un usuario y lo registra en la bitácora';

    public function handle(DesbloquearUsuario $desbloquearUsuario): int
    {
        $username = Str::lower(trim((string) $this->argument('username')));
        $usuario = User::query()->where('username', $username)->first();

        if ($usuario === null) {
            $this->error("No existe el usuario «{$username}».");

            return self::FAILURE;
        }

        $motivo = trim((string) $this->option('motivo'));

        if (! $desbloquearUsuario->handle($usuario, $motivo !== '' ? $motivo : null, dispositivo: 'consola')) {
            $this->info("El usuario «{$username}» no tenía intentos fallidos ni bloqueo: no se cambió nada.");

            return self::SUCCESS;
        }

        $this->info("Usuario «{$username}» desbloqueado; quedó registrado en la bitácora.");

        return self::SUCCESS;
    }
}
