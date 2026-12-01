<?php

use App\Http\Controllers\Acceso\AuthController;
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
    // Público, con límite estricto por IP además del bloqueo por usuario.
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');

    // Solo exigen un token válido: sirven a cualquier rol, sin permiso de la tabla.
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');
    });
});
