<?php

namespace Tests\Feature\Chat;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpenClawAnalyzerCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_comando_imprime_un_informe_sanitizado_sin_modificar_datos(): void
    {
        $base = dirname(__DIR__, 2) . '/Fixtures/OpenClaw';

        $this->artisan('agents:analyze-openclaw', [
            '--config' => $base . '/openclaw.json',
            '--guidance' => $base . '/agent-guidance',
            '--projects' => $base . '/projects',
        ])
            ->expectsOutputToContain('tutor-programacion')
            ->doesntExpectOutputToContain('fixture-api-key-DO-NOT-OUTPUT')
            ->assertExitCode(0);
    }
}
