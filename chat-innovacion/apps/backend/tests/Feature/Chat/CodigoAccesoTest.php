<?php

namespace Tests\Feature\Chat;

use App\Mail\CodigoAccesoMail;
use App\Models\MntCodigoAcceso;
use App\Models\MntUsuario;
use App\Services\Auth\CodigoAccesoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Acceso con código de un solo uso.
 *
 * Lo que se protege: que nadie averigüe qué correos tienen cuenta, que un
 * código no se pueda reutilizar ni adivinar a fuerza bruta, y que la sesión
 * dure lo que diga la configuración.
 */
class CodigoAccesoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    /** Lee el código real del correo que se envió */
    private function codigoEnviado(): string
    {
        $capturado = null;

        Mail::assertSent(CodigoAccesoMail::class, function (CodigoAccesoMail $mail) use (&$capturado) {
            $capturado = $mail->codigo;

            return true;
        });

        return (string) $capturado;
    }

    private function solicitar(string $email): void
    {
        $this->postJson('/api/auth/codigo/solicitar', ['email' => $email])->assertOk();
    }

    // ── Solicitar ───────────────────────────────────────────────

    public function test_envia_un_codigo_al_correo_de_una_cuenta_existente(): void
    {
        $usuario = MntUsuario::factory()->create();

        $this->solicitar($usuario->email);

        Mail::assertSent(CodigoAccesoMail::class);
        $this->assertSame(1, MntCodigoAcceso::where('usuario_id', $usuario->id)->count());
    }

    public function test_no_revela_si_el_correo_tiene_cuenta(): void
    {
        $usuario = MntUsuario::factory()->create();

        $conCuenta = $this->postJson('/api/auth/codigo/solicitar', ['email' => $usuario->email]);
        $sinCuenta = $this->postJson('/api/auth/codigo/solicitar', ['email' => 'nadie@ejemplo.com']);

        // Misma respuesta: si difirieran, se podría enumerar quién tiene cuenta
        $this->assertSame($conCuenta->status(), $sinCuenta->status());
        $this->assertSame($conCuenta->json('message'), $sinCuenta->json('message'));
    }

    public function test_no_envia_nada_a_un_correo_sin_cuenta(): void
    {
        $this->solicitar('nadie@ejemplo.com');

        Mail::assertNothingSent();
    }

    public function test_no_envia_nada_a_una_cuenta_desactivada(): void
    {
        $usuario = MntUsuario::factory()->inactivo()->create();

        $this->solicitar($usuario->email);

        Mail::assertNothingSent();
    }

    public function test_guarda_el_hash_y_nunca_el_codigo(): void
    {
        $usuario = MntUsuario::factory()->create();

        $this->solicitar($usuario->email);

        $registro = MntCodigoAcceso::firstOrFail();
        $codigo   = $this->codigoEnviado();

        $this->assertNotSame($codigo, $registro->codigo_hash);
        $this->assertTrue(Hash::check($codigo, $registro->codigo_hash));
    }

    public function test_el_codigo_tiene_la_longitud_configurada_y_es_alfanumerico(): void
    {
        $usuario = MntUsuario::factory()->create();

        $this->solicitar($usuario->email);
        $codigo = $this->codigoEnviado();

        $this->assertSame((int) config('acceso.codigo.longitud'), mb_strlen($codigo));
        $this->assertMatchesRegularExpression('/^[A-Z0-9]+$/', $codigo);
    }

    public function test_pedir_otro_codigo_invalida_el_anterior(): void
    {
        $usuario = MntUsuario::factory()->create();
        $servicio = app(CodigoAccesoService::class);

        $servicio->solicitar($usuario->email);
        $primero = $this->codigoEnviado();

        // Sin esto quedarían dos códigos vivos a la vez
        config(['acceso.codigo.espera_reenvio_segundos' => 0]);
        $servicio->solicitar($usuario->email);

        $this->expectExceptionMessage('El código no es válido o ya venció');
        $servicio->verificar($usuario->email, $primero);
    }

    public function test_rechaza_pedir_otro_codigo_demasiado_pronto(): void
    {
        $usuario = MntUsuario::factory()->create();

        $this->solicitar($usuario->email);

        $this->postJson('/api/auth/codigo/solicitar', ['email' => $usuario->email])
            ->assertStatus(429)
            ->assertJsonPath('codigo', 'CODIGO_DEMASIADO_PRONTO');
    }

    // ── Verificar ───────────────────────────────────────────────

    public function test_el_codigo_correcto_abre_la_sesion(): void
    {
        $usuario = MntUsuario::factory()->create();
        $this->solicitar($usuario->email);

        $respuesta = $this->postJson('/api/auth/codigo/verificar', [
            'email'  => $usuario->email,
            'codigo' => $this->codigoEnviado(),
        ])->assertOk();

        $this->assertNotEmpty($respuesta->json('data.token'));
        $this->assertSame($usuario->id, $respuesta->json('data.id_usuario'));
    }

    public function test_el_codigo_solo_sirve_una_vez(): void
    {
        $usuario = MntUsuario::factory()->create();
        $this->solicitar($usuario->email);
        $codigo = $this->codigoEnviado();

        $this->postJson('/api/auth/codigo/verificar', ['email' => $usuario->email, 'codigo' => $codigo])->assertOk();

        $this->postJson('/api/auth/codigo/verificar', ['email' => $usuario->email, 'codigo' => $codigo])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'CODIGO_INVALIDO');
    }

    public function test_acepta_el_codigo_en_minuscula_y_con_espacios(): void
    {
        $usuario = MntUsuario::factory()->create();
        $this->solicitar($usuario->email);

        // Pegarlo desde el correo arrastra espacios; teclearlo, minúsculas
        $this->postJson('/api/auth/codigo/verificar', [
            'email'  => $usuario->email,
            'codigo' => ' ' . mb_strtolower($this->codigoEnviado()) . ' ',
        ])->assertOk();
    }

    public function test_rechaza_un_codigo_vencido(): void
    {
        $usuario = MntUsuario::factory()->create();
        $this->solicitar($usuario->email);
        $codigo = $this->codigoEnviado();

        MntCodigoAcceso::query()->update(['expira_en' => now()->subMinute()]);

        $this->postJson('/api/auth/codigo/verificar', ['email' => $usuario->email, 'codigo' => $codigo])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'CODIGO_INVALIDO');
    }

    public function test_rechaza_el_codigo_de_otra_persona(): void
    {
        $ana = MntUsuario::factory()->create();
        $luis = MntUsuario::factory()->create();

        $this->solicitar($ana->email);
        $codigoDeAna = $this->codigoEnviado();

        $this->postJson('/api/auth/codigo/verificar', ['email' => $luis->email, 'codigo' => $codigoDeAna])
            ->assertStatus(422);
    }

    public function test_bloquea_el_codigo_tras_varios_intentos_fallidos(): void
    {
        config(['acceso.codigo.max_intentos' => 3]);
        $usuario = MntUsuario::factory()->create();
        $this->solicitar($usuario->email);
        $codigo = $this->codigoEnviado();

        $servicio = app(CodigoAccesoService::class);

        for ($i = 0; $i < 2; $i++) {
            try {
                $servicio->verificar($usuario->email, 'XXXXXX');
            } catch (\Throwable) {
                // se esperan
            }
        }

        try {
            $servicio->verificar($usuario->email, 'XXXXXX');
            $this->fail('Debió bloquearse');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Demasiados intentos', $e->getMessage());
        }

        // Y el código correcto tampoco sirve ya: hay que pedir otro
        $this->postJson('/api/auth/codigo/verificar', ['email' => $usuario->email, 'codigo' => $codigo])
            ->assertStatus(422);
    }

    public function test_una_cuenta_desactivada_no_puede_canjear_su_codigo(): void
    {
        $usuario = MntUsuario::factory()->create();
        $this->solicitar($usuario->email);
        $codigo = $this->codigoEnviado();

        $usuario->update(['activo' => false]);

        $this->postJson('/api/auth/codigo/verificar', ['email' => $usuario->email, 'codigo' => $codigo])
            ->assertStatus(422);
    }

    public function test_el_administrador_recibe_sus_rutas_al_entrar_con_codigo(): void
    {
        $admin = MntUsuario::factory()->admin()->create();
        $this->solicitar($admin->email);

        $respuesta = $this->postJson('/api/auth/codigo/verificar', [
            'email'  => $admin->email,
            'codigo' => $this->codigoEnviado(),
        ])->assertOk();

        $this->assertSame(
            ['chat', 'home', 'usuarios', 'configuracion'],
            array_column($respuesta->json('data.allowed_routes'), 'nombre_uri'),
        );
    }

    // ── Duración de la sesión ───────────────────────────────────

    public function test_la_sesion_dura_lo_que_dice_la_configuracion(): void
    {
        $this->assertSame((int) config('acceso.duracion_sesion_minutos'), (int) config('jwt.ttl'));
        $this->assertGreaterThan((int) config('jwt.ttl'), (int) config('jwt.refresh_ttl'));
        $this->assertGreaterThanOrEqual(0, (int) config('jwt.blacklist_grace_period'));
    }

    public function test_permite_renovar_un_token_vencido_dentro_de_refresh_ttl(): void
    {
        $usuario = MntUsuario::factory()->create();
        $this->solicitar($usuario->email);

        $login = $this->postJson('/api/auth/codigo/verificar', [
            'email'  => $usuario->email,
            'codigo' => $this->codigoEnviado(),
        ])->assertOk();

        $tokenInicial = (string) $login->json('data.token');

        // Avanza más allá de JWT_TTL pero dentro de JWT_REFRESH_TTL
        $this->travel((int) config('jwt.ttl') + 5)->minutes();

        $refresh = $this->withHeader('Authorization', "Bearer {$tokenInicial}")
            ->postJson('/api/auth/refresh')
            ->assertOk();

        $tokenNuevo = (string) $refresh->json('data.token');
        $this->assertNotEmpty($tokenNuevo);
        $this->assertNotSame($tokenInicial, $tokenNuevo);
    }

    public function test_la_respuesta_dice_cuando_vence_la_sesion(): void
    {
        $usuario = MntUsuario::factory()->create();
        $this->solicitar($usuario->email);

        $respuesta = $this->postJson('/api/auth/codigo/verificar', [
            'email'  => $usuario->email,
            'codigo' => $this->codigoEnviado(),
        ])->assertOk();

        $this->assertNotEmpty($respuesta->json('data.expira_en'));
    }

    // ── Validación y purga ──────────────────────────────────────

    public function test_rechaza_un_correo_con_formato_invalido(): void
    {
        $this->postJson('/api/auth/codigo/solicitar', ['email' => 'no-es-correo'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_purga_los_codigos_viejos(): void
    {
        $usuario = MntUsuario::factory()->create();
        $this->solicitar($usuario->email);

        MntCodigoAcceso::query()->update(['created_at' => now()->subDays(2)]);

        $this->artisan('codigos:purgar')->assertSuccessful();
        $this->assertSame(0, MntCodigoAcceso::count());
    }

    public function test_la_purga_respeta_los_codigos_recientes(): void
    {
        $usuario = MntUsuario::factory()->create();
        $this->solicitar($usuario->email);

        $this->artisan('codigos:purgar')->assertSuccessful();
        $this->assertSame(1, MntCodigoAcceso::count());
    }
}
