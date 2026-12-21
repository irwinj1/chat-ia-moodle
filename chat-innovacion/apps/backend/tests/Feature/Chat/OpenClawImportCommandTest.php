<?php

namespace Tests\Feature\Chat;

use App\Models\CtlAgente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpenClawImportCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_importa_solo_con_la_bandera_apply_y_no_muestra_prompts(): void
    {
        $config = dirname(__DIR__, 2) . '/Fixtures/OpenClaw/openclaw.json';

        $this->artisan('agents:import-openclaw', ['--config' => $config])
            ->expectsOutputToContain('dry_run')
            ->doesntExpectOutputToContain('Eres tutor')
            ->assertExitCode(0);
        $this->assertSame(0, CtlAgente::count());

        $this->artisan('agents:import-openclaw', ['--config' => $config, '--apply' => true])
            ->expectsOutputToContain('applied')
            ->doesntExpectOutputToContain('fixture-api-key-DO-NOT-OUTPUT')
            ->assertExitCode(0);
        $this->assertSame(1, CtlAgente::count());
    }
}
