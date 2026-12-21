<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Extensión unaccent de PostgreSQL: la usa el trait Search para buscar sin distinguir tildes.
 * Es "trusted" desde PostgreSQL 13: la crea el dueño de la base sin ser superusuario.
 * En SQLite (tests) no aplica; ahí TestCase registra una función unaccent equivalente.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS unaccent');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP EXTENSION IF EXISTS unaccent');
        }
    }
};
