<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Acceso\DesbloquearUsuario;
use App\Enums\EstadoUsuario;
use App\Enums\OrigenEvento;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Quita el bloqueo por intentos fallidos de un usuario. Desde la raíz:
 * make desbloquear USUARIO=<username> QUIEN=<username> MOTIVO="...".
 *
 * Exige el motivo y quién lo autoriza: un administrador técnico o encargado de evento activo
 * (Rol::puedeAutorizarDesbloqueos). Los dos quedan en la bitácora. El endpoint equivalente para
 * ADT/ENC es una tarea posterior.
 */
final class DesbloquearUsuarioCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'usuarios:desbloquear
        {username : Usuario a desbloquear}
        {--quien= : Usuario que autoriza el desbloqueo (administrador técnico o encargado de evento activo)}
        {--motivo= : Motivo que queda en la bitácora}';

    /**
     * @var string
     */
    protected $description = 'Quita el bloqueo por intentos fallidos de un usuario y lo registra en la bitácora';

    public function handle(DesbloquearUsuario $desbloquearUsuario): int
    {
        $motivo = trim((string) $this->option('motivo'));
        $quien = Str::lower(trim((string) $this->option('quien')));

        if ($motivo === '') {
            $this->error('Indica el motivo con --motivo="...": queda en la bitácora.');

            return self::FAILURE;
        }

        if ($quien === '') {
            $this->error('Indica quién autoriza con --quien=<username> (administrador técnico o encargado de evento activo).');

            return self::FAILURE;
        }

        $username = Str::lower(trim((string) $this->argument('username')));
        $usuario = User::query()->where('username', $username)->first();

        if ($usuario === null) {
            $this->error("No existe el usuario «{$username}».");

            return self::FAILURE;
        }

        $autoriza = User::query()->where('username', $quien)->first();

        if ($autoriza === null || $autoriza->estado !== EstadoUsuario::Activo || ! $autoriza->role->puedeAutorizarDesbloqueos()) {
            $this->error("«{$quien}» no puede autorizar desbloqueos: debe ser un administrador técnico o encargado de evento activo.");

            return self::FAILURE;
        }

        if (! $desbloquearUsuario->handle($usuario, $autoriza, $motivo, dispositivo: 'consola', origen: OrigenEvento::Consola)) {
            $this->info("El usuario «{$username}» no tenía intentos fallidos ni bloqueo: no se cambió nada.");

            return self::SUCCESS;
        }

        $this->info("Usuario «{$username}» desbloqueado por «{$quien}»; quedó registrado en la bitácora.");

        return self::SUCCESS;
    }
}
