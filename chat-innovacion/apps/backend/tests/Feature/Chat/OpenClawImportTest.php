<?php

namespace Tests\Feature\Chat;

use App\Models\CtlAgente;
use App\Models\CtlAgenteVersion;
use App\Services\Agente\OpenClawImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpenClawImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_previsualizar_no_escribe_y_aplicar_es_idempotente(): void
    {
        $config = dirname(__DIR__, 2) . '/Fixtures/OpenClaw/openclaw.json';
        $importador = app(OpenClawImportService::class);

        $preview = $importador->importar($config, false);
        $this->assertSame('dry_run', $preview['status']);
        $this->assertSame(1, $preview['counts']['to_create']);
        $this->assertSame(0, CtlAgente::count());
        $this->assertStringNotContainsString('Eres tutor', json_encode($preview));

        $primera = $importador->importar($config, true);
        $agente = CtlAgente::query()->where('external_id', 'tutor-programacion')->firstOrFail();
        $version = CtlAgenteVersion::query()->where('agente_id', $agente->id)->firstOrFail();

        $this->assertSame('applied', $primera['status']);
        $this->assertFalse($agente->activo);
        $this->assertSame('Eres tutor', $version->prompt_sistema);
        $this->assertSame(['search_knowledge', 'moodle_get_courses'], $version->herramientas);
        $this->assertStringNotContainsString('fixture-api-key-DO-NOT-OUTPUT', json_encode($primera));

        $segunda = $importador->importar($config, true);

        $this->assertSame(1, $segunda['counts']['unchanged']);
        $this->assertSame(1, CtlAgente::count());
        $this->assertSame(1, CtlAgenteVersion::count());
    }
}
