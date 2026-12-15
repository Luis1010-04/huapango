<?php

use App\Enums\Accion;
use App\Enums\Modulo;
use App\Http\Controllers\Acceso\AuthController;
use App\Http\Controllers\Inscripcion\ConsultaDeParejasController;
use App\Http\Controllers\Inscripcion\ParejaController;
use App\Http\Middleware\ExigirPermiso;
use App\Http\Middleware\SinCache;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas del API — prefijo /api/v1 (ver bootstrap/app.php)
|--------------------------------------------------------------------------
|
| Todo está prohibido por defecto. Cada ruta nueva lleva 'auth:sanctum' y declara su permiso de la
| tabla central con ExigirPermiso::para(Modulo::..., Accion::...) (app/Domain/Acceso/MatrizPermisos).
| Una prueba recorre las rutas y falla si alguna no lo hace (tests/Feature/RutasDelApiTest.php).
| Todas pasan además por el límite estándar de peticiones ('throttle:api').
|
*/

Route::prefix('auth')->name('auth.')->group(function () {
    // Público, con límites estrictos (por IP y usuario, y por IP) además del bloqueo por usuario. Su
    // respuesta trae el token: no se guarda en caché (SinCache va primero para cubrir también el 429).
    Route::post('login', [AuthController::class, 'login'])->middleware([SinCache::class, 'throttle:login'])->name('login');

    // Solo exigen un token válido: sirven a cualquier rol, sin permiso de la tabla.
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');
    });
});

Route::middleware('auth:sanctum')->prefix('parejas')->name('parejas.')->group(function () {
    // No guarda: calcula la categoría y los avisos con los mismos datos del alta.
    Route::post('previsualizacion', [ParejaController::class, 'previsualizar'])
        ->middleware(ExigirPermiso::para(Modulo::Inscripciones, Accion::Crear))
        ->name('previsualizacion');

    Route::post('/', [ParejaController::class, 'registrar'])
        ->middleware(ExigirPermiso::para(Modulo::Inscripciones, Accion::Crear))
        ->name('registrar');

    // Datos personales, también de menores: las respuestas no se guardan en caché.
    Route::middleware([SinCache::class, ExigirPermiso::para(Modulo::Inscripciones, Accion::Ver)])->group(function () {
        Route::get('/', [ConsultaDeParejasController::class, 'listar'])->name('listar');
        Route::get('{folio}', [ConsultaDeParejasController::class, 'mostrar'])
            ->where('folio', '[A-Za-z0-9._-]+')
            ->name('mostrar');
    });
});
