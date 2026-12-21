<?php

namespace Tests\Feature\Usuario;

use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * POST /api/usuarios
 */
class CrearUsuarioTest extends TestCase
{
    use RefreshDatabase;

    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'nombre'   => 'Ana García',
            'email'    => 'ana@example.com',
            'password' => 'secreto123',
        ], $cambios);
    }

    public function test_crea_el_usuario_con_la_contrasena_cifrada(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();

        $this->actingAs($autenticado, 'api')
            ->postJson('/api/usuarios', $this->datosValidos())
            ->assertCreated()
            ->assertJson(['message' => 'Usuario creado correctamente.']);

        $usuario = MntUsuario::where('email', 'ana@example.com')->firstOrFail();
        $this->assertSame('Ana García', $usuario->nombre);
        $this->assertTrue(Hash::check('secreto123', $usuario->password));
    }

    /**
     * Una regla del FormRequest por caso.
     */
    public static function datosInvalidos(): array
    {
        return [
            'sin nombre'          => [['nombre' => ''], 'nombre', 'El nombre es obligatorio'],
            'nombre muy largo'    => [['nombre' => str_repeat('a', 151)], 'nombre', 'El nombre no puede superar 150 caracteres'],
            'sin email'           => [['email' => ''], 'email', 'El correo electrónico es obligatorio'],
            'email sin formato'   => [['email' => 'no-es-un-correo'], 'email', 'El correo electrónico no tiene un formato válido'],
            'email muy largo'     => [['email' => str_repeat('a', 250) . '@example.com'], 'email', 'El campo correo electrónico no debe ser mayor que 255 caracteres'],
            'sin contraseña'      => [['password' => ''], 'password', 'La contraseña es obligatoria'],
            'contraseña muy corta' => [['password' => '12345'], 'password', 'La contraseña debe tener al menos 6 caracteres'],
        ];
    }

    #[DataProvider('datosInvalidos')]
    public function test_responde_422_si_los_datos_no_son_validos(array $cambios, string $campo, string $mensaje): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();

        $this->actingAs($autenticado, 'api')
            ->postJson('/api/usuarios', $this->datosValidos($cambios))
            ->assertStatus(422)
            ->assertJson(['status' => 422, 'codigo' => 'VALIDACION', 'message' => $mensaje])
            ->assertJsonPath("errors.{$campo}.0", $mensaje);
    }

    public function test_responde_422_si_el_email_ya_esta_registrado(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();
        MntUsuario::factory()->create(['email' => 'ana@example.com']);

        $this->actingAs($autenticado, 'api')
            ->postJson('/api/usuarios', $this->datosValidos())
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'Este correo electrónico ya está registrado');

        $this->assertSame(1, MntUsuario::where('email', 'ana@example.com')->count());
    }
}
