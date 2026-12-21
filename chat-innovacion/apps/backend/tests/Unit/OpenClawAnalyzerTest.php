<?php

namespace Tests\Unit;

use App\Services\Agente\OpenClawAnalyzer;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class OpenClawAnalyzerTest extends TestCase
{
    public function test_genera_un_inventario_sanitizado_de_agentes_y_archivos(): void
    {
        $base = dirname(__DIR__) . '/Fixtures/OpenClaw';
        $analizador = new OpenClawAnalyzer();

        $informe = $analizador->analizar(
            $base . '/openclaw.json',
            $base . '/agent-guidance',
            $base . '/projects',
        );

        $this->assertSame(1, $informe['counts']['agents']);
        $this->assertSame('tutor-programacion', $informe['agents'][0]['id']);
        $this->assertTrue($informe['agents'][0]['has_prompt']);
        $this->assertSame('ollama/qwen3', $informe['agents'][0]['model']);
        $this->assertContains('tools_require_reconstruction', $informe['agents'][0]['compatibility']);
        $this->assertContains('sandbox_required', $informe['agents'][0]['compatibility']);
        $this->assertCount(1, $informe['files']['guidance']);
        $this->assertCount(1, $informe['files']['projects']);
        $this->assertSame(['$.providers.apiKey'], $informe['sensitive_settings']);

        $json = json_encode($informe, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('fixture-api-key-DO-NOT-OUTPUT', $json);
        $this->assertStringNotContainsString('Eres tutor', $json);
        $this->assertStringNotContainsString('/users/teacher/workspace', $json);
    }

    public function test_rechaza_un_archivo_configuracion_json_invalido(): void
    {
        $base = dirname(__DIR__) . '/Fixtures/OpenClaw';
        $analizador = new OpenClawAnalyzer();

        $this->expectException(InvalidArgumentException::class);
        $analizador->analizar($base . '/invalid.json', $base . '/agent-guidance', $base . '/projects');
    }
}
