<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Salvaguarda: RefreshDatabase borra y recrea tablas; jamás debe tocar la base
     * de desarrollo ni la del evento. Solo se aceptan bases *_test. Se valida aquí
     * porque createApplication() corre antes de los traits de la prueba.
     *
     * @return Application
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $config = $app->make('config');
        $database = (string) $config->get('database.connections.'.$config->get('database.default').'.database');

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Las pruebas solo pueden correr contra una base *_test (actual: {$database}). Revisa phpunit.xml."
            );
        }

        return $app;
    }
}
