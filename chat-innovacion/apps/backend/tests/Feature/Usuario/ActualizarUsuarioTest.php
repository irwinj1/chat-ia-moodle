<?php

namespace Tests\Feature\Usuario;

use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * POST /api/usuarios/{id} (simula PUT para aceptar multipart/form-data)
 */
class ActualizarUsuarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_actualiza_los_campos_enviados(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();
        $usuario = MntUsuario::factory()->create(['nombre' => 'Ana', 'email' => 'ana@example.com']);

        $this->actingAs($autenticado, 'api')
            ->postJson("/api/usuarios/{$usuario->id}", ['nombre' => 'Ana García'])
            ->assertOk()
            ->assertJson(['message' => 'Usuario actualizado correctamente.']);

        $this->assertDatabaseHas('mnt_usuario', [
            'id'     => $usuario->id,
            'nombre' => 'Ana García',
            'email'  => 'ana@example.com',
        ]);
    }

    public function test_conserva_la_contrasena_si_llega_vacia(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();
        $usuario = MntUsuario::factory()->create(['password' => 'original123']);

        $this->actingAs($autenticado, 'api')
            ->postJson("/api/usuarios/{$usuario->id}", ['nombre' => 'Nuevo nombre', 'password' => ''])
            ->assertOk();

        $this->assertTrue(Hash::check('original123', $usuario->fresh()->password));
    }

    public function test_cambia_la_contrasena_si_llega_una_nueva(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();
        $usuario = MntUsuario::factory()->create(['password' => 'original123']);

        $this->actingAs($autenticado, 'api')
            ->postJson("/api/usuarios/{$usuario->id}", ['password' => 'nueva12345'])
            ->assertOk();

        $this->assertTrue(Hash::check('nueva12345', $usuario->fresh()->password));
    }

    public function test_permite_conservar_su_propio_email(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();
        $usuario = MntUsuario::factory()->create(['email' => 'ana@example.com']);

        $this->actingAs($autenticado, 'api')
            ->postJson("/api/usuarios/{$usuario->id}", ['email' => 'ana@example.com'])
            ->assertOk();
    }

    public function test_responde_404_si_no_existe(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();

        $this->actingAs($autenticado, 'api')
            ->postJson('/api/usuarios/999999', ['nombre' => 'Otro'])
            ->assertStatus(404)
            ->assertJson(['codigo' => 'NO_ENCONTRADO']);
    }

    public function test_responde_404_si_el_id_no_es_numerico(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();
        $otro = MntUsuario::factory()->create();

        // Una coma en el id alteraría una regla unique armada como texto
        $this->actingAs($autenticado, 'api')
            ->postJson("/api/usuarios/{$autenticado->id},email", ['email' => $otro->email])
            ->assertStatus(404)
            ->assertJson(['codigo' => 'NO_ENCONTRADO']);
    }

    public function test_responde_422_si_el_email_es_de_otro_usuario(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();
        MntUsuario::factory()->create(['email' => 'ocupado@example.com']);
        $usuario = MntUsuario::factory()->create(['email' => 'ana@example.com']);

        $this->actingAs($autenticado, 'api')
            ->postJson("/api/usuarios/{$usuario->id}", ['email' => 'ocupado@example.com'])
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'Este correo electrónico ya está registrado');

        $this->assertDatabaseHas('mnt_usuario', ['id' => $usuario->id, 'email' => 'ana@example.com']);
    }

    /**
     * Una regla del FormRequest por caso. Los campos son opcionales (sometimes), pero si llegan se validan.
     */
    public static function datosInvalidos(): array
    {
        return [
            'nombre vacío'         => [['nombre' => ''], 'nombre', 'El nombre es obligatorio'],
            'nombre muy largo'     => [['nombre' => str_repeat('a', 151)], 'nombre', 'El nombre no puede superar 150 caracteres'],
            'email vacío'          => [['email' => ''], 'email', 'El correo electrónico es obligatorio'],
            'email sin formato'    => [['email' => 'no-es-un-correo'], 'email', 'El correo electrónico no tiene un formato válido'],
            'email muy largo'      => [['email' => str_repeat('a', 250) . '@example.com'], 'email', 'El campo correo electrónico no debe ser mayor que 255 caracteres'],
            'contraseña muy corta' => [['password' => '12345'], 'password', 'La contraseña debe tener al menos 6 caracteres'],
        ];
    }

    #[DataProvider('datosInvalidos')]
    public function test_responde_422_si_los_datos_no_son_validos(array $datos, string $campo, string $mensaje): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();
        $usuario = MntUsuario::factory()->create(['nombre' => 'Ana', 'email' => 'ana@example.com']);

        $this->actingAs($autenticado, 'api')
            ->postJson("/api/usuarios/{$usuario->id}", $datos)
            ->assertStatus(422)
            ->assertJson(['status' => 422, 'codigo' => 'VALIDACION', 'message' => $mensaje])
            ->assertJsonPath("errors.{$campo}.0", $mensaje);

        $this->assertDatabaseHas('mnt_usuario', ['id' => $usuario->id, 'nombre' => 'Ana', 'email' => 'ana@example.com']);
    }
}
