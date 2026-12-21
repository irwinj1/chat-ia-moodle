<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->registrarUnaccentEnSqlite();
    }

    /**
     * phpunit.xml corre los tests en SQLite, que no tiene la extensión unaccent de PostgreSQL.
     * Se registra una función equivalente para que el trait Search se pruebe igual que en producción.
     * Contra PostgreSQL (tests/pgsql.sh) se usa la extensión real.
     */
    private function registrarUnaccentEnSqlite(): void
    {
        $conexion = DB::connection();

        if ($conexion->getDriverName() !== 'sqlite') {
            return;
        }

        $conexion->getPdo()->sqliteCreateFunction(
            'unaccent',
            fn (?string $valor) => $valor === null ? null : Str::ascii($valor),
            1,
        );
    }
}
