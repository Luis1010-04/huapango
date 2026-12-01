<?php

namespace App\Providers;

use App\Domain\Acceso\MatrizPermisos;
use App\Domain\Acceso\Permiso;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->definirPermisos();
    }

    /**
     * Un Gate por permiso (inscripciones.crear, ...) leído de la tabla central. Sin Gate::before:
     * ningún rol, ni el administrador técnico, tiene permisos fuera de la tabla.
     */
    private function definirPermisos(): void
    {
        foreach (Permiso::todos() as $permiso) {
            Gate::define(
                $permiso->clave(),
                static fn (User $usuario): bool => MatrizPermisos::permite($usuario->role, $permiso),
            );
        }
    }
}
