<?php

use App\Models\Bitacora;
use App\Models\Concurso;
use Illuminate\Support\Facades\DB;

/*
 * La bitácora es de solo inserción: el trigger bitacora_solo_insercion rechaza UPDATE y DELETE,
 * y bitacora_sin_truncate rechaza TRUNCATE (directo o en cascada).
 */

function registroDeBitacora(): Bitacora
{
    return Bitacora::query()->create([
        'accion' => 'pareja.tarjeta_corregida',
        'entidad' => 'parejas',
        'entidad_id' => 1,
        'antes' => ['numero_tarjeta' => 12],
        'despues' => ['numero_tarjeta' => 21],
        'motivo' => 'Se tecleó mal el número',
    ]);
}

it('guarda un registro nuevo sin hash (la cadena de integridad está pendiente)', function () {
    $registro = registroDeBitacora();

    $fila = DB::table('bitacora')->where('id', $registro->id)->first();

    expect($fila)->not->toBeNull()
        ->and($fila->created_at)->not->toBeNull()
        ->and($fila->hash_anterior)->toBeNull()
        ->and($fila->hash)->toBeNull();
});

it('rechaza modificar un registro', function () {
    $registro = registroDeBitacora();

    esperarRechazo('solo inserción', fn () => DB::table('bitacora')
        ->where('id', $registro->id)
        ->update(['motivo' => 'Texto alterado']));

    expect(DB::table('bitacora')->where('id', $registro->id)->value('motivo'))->toBe('Se tecleó mal el número');
});

it('rechaza borrar un registro', function () {
    $registro = registroDeBitacora();

    esperarRechazo('solo inserción', fn () => DB::table('bitacora')->where('id', $registro->id)->delete());

    expect(DB::table('bitacora')->where('id', $registro->id)->exists())->toBeTrue();
});

it('rechaza vaciarla con TRUNCATE, directo o en cascada', function (string $sentencia) {
    $registro = registroDeBitacora();

    esperarRechazo('solo inserción: TRUNCATE no permitido', fn () => DB::statement($sentencia));

    expect(DB::table('bitacora')->where('id', $registro->id)->exists())->toBeTrue();
})->with([
    'TRUNCATE bitacora' => ['TRUNCATE bitacora'],
    'TRUNCATE concursos CASCADE' => ['TRUNCATE concursos CASCADE'],
    'TRUNCATE users CASCADE' => ['TRUNCATE users CASCADE'],
]);

it('rechaza el truncate() de Laravel sobre concursos, que en PostgreSQL va en cascada', function () {
    $registro = registroDeBitacora();

    esperarRechazo('solo inserción: TRUNCATE no permitido', fn () => Concurso::query()->truncate());

    expect(DB::table('bitacora')->where('id', $registro->id)->exists())->toBeTrue();
});

it('sigue aceptando inserciones después de rechazar un TRUNCATE', function () {
    registroDeBitacora();
    esperarRechazo('solo inserción', fn () => DB::statement('TRUNCATE bitacora'));

    registroDeBitacora();

    expect(DB::table('bitacora')->count())->toBe(2);
});
