<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CtlRolPermisoSeeder::class,
            MntUsuarioSeeder::class,
            CtlAgenteSeeder::class,
            CtlGrupoSeeder::class,
            CtlAgenteDocenteSeeder::class,
        ]);
    }
}
