<?php

namespace Database\Seeders;

use App\Models\CtlGrupo;
use Illuminate\Database\Seeder;

/**
 * Grupos institucionales iniciales para segmentar agentes por perfil.
 */
class CtlGrupoSeeder extends Seeder
{
    public function run(): void
    {
        $grupos = [
            [
                'slug'        => 'docentes',
                'nombre'      => 'Docentes',
                'descripcion' => 'Personal docente con acceso a asistentes pedagógicos y herramientas académicas.',
                'activo'      => true,
            ],
            [
                'slug'        => 'estudiantes',
                'nombre'      => 'Estudiantes',
                'descripcion' => 'Estudiantes con acceso a tutores académicos y asistentes de apoyo al aprendizaje.',
                'activo'      => true,
            ],
        ];

        foreach ($grupos as $datos) {
            CtlGrupo::firstOrCreate(['slug' => $datos['slug']], $datos);
        }
    }
}
