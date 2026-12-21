<?php

namespace Database\Seeders;

use App\Models\CtlAgente;
use App\Services\Agente\AgenteVersionService;
use Illuminate\Database\Seeder;

/**
 * Agentes iniciales de la plataforma.
 *
 * No declaran modelo preferido: el usuario elige entre los que tiene
 * permitidos. El catálogo de modelos lo trae `php artisan modelos:sincronizar`.
 */
class CtlAgenteSeeder extends Seeder
{
    public function run(): void
    {
        $agentes = [
            [
                'nombre'         => 'Asistente general',
                'descripcion'    => 'Responde consultas generales y ayuda a redactar',
                'prompt_sistema' => 'Eres un asistente de la Secretaría de Innovación de El Salvador. '
                    . 'Respondes en español, de forma clara y concreta. Si no sabes algo, lo dices '
                    . 'en vez de inventarlo. Cuando cites una norma o un dato oficial, indicas que '
                    . 'debe verificarse en la fuente.',
                'temperatura'    => 0.70,
            ],
            [
                'nombre'         => 'Asistente de programación',
                'descripcion'    => 'Ayuda con código, revisiones y resolución de errores',
                'prompt_sistema' => 'Eres un asistente de programación. Respondes en español con '
                    . 'ejemplos de código en bloques con su lenguaje indicado. Prefieres soluciones '
                    . 'simples y explicas por qué, no solo qué. Señalas los riesgos de seguridad '
                    . 'cuando los veas.',
                'temperatura'    => 0.30,
            ],
            [
                'nombre'         => 'Analista de datos',
                'descripcion'    => 'Interpreta datos, estadísticas e indicadores',
                'prompt_sistema' => 'Eres un analista de datos. Respondes en español. Explicas los '
                    . 'supuestos de cada cálculo y adviertes cuando los datos no alcanzan para '
                    . 'sostener una conclusión. Usas tablas cuando ayudan a comparar.',
                'temperatura'    => 0.20,
            ],
        ];

        foreach ($agentes as $datos) {
            $agente = CtlAgente::firstOrCreate(['nombre' => $datos['nombre']], $datos);

            if (! $agente->versionActiva()->exists()) {
                app(AgenteVersionService::class)->publicarSiguiente($agente->id, []);
            }
        }
    }
}
