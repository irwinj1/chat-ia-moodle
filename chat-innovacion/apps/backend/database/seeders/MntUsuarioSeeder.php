<?php

namespace Database\Seeders;

use App\Models\MntUsuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MntUsuarioSeeder extends Seeder
{
    public function run(): void
    {
        // La cuenta y contraseña de demostración solo existen en entornos locales/de prueba.
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $admin = MntUsuario::firstOrCreate(
            ['email' => config('demo.admin_email')],
            [
                'nombre'          => 'Administrador de demostración',
                'password'        => Hash::make((string) config('demo.admin_password')),
                'rol'             => MntUsuario::ROL_ADMIN,
                'activo'          => true,
                'estado_registro' => MntUsuario::ESTADO_APROBADO,
                'aprobado_at'     => now(),
            ],
        );

        $rolAdmin = \App\Models\CtlRol::query()->where('codigo', \App\Models\CtlRol::CODIGO_ADMIN)->first();
        if ($rolAdmin !== null) {
            $admin->roles()->syncWithoutDetaching([$rolAdmin->id => ['asignado_en' => now()]]);
        }
    }
}
