<?php

namespace Tests\Feature\Usuario;

use App\Models\MntUsuario;
use App\Services\Usuario\UsuarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * GET /api/usuarios
 *
 * La búsqueda (?search=) no distingue mayúsculas ni tildes: unaccent + ILIKE en PostgreSQL y
 * unaccent + LIKE en SQLite, donde tests/TestCase.php registra la función unaccent.
 */
class ListarUsuariosTest extends TestCase
{
    use RefreshDatabase;

    public function test_devuelve_la_pagina_pedida_y_el_total(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();
        MntUsuario::factory()->count(4)->create();

        $this->actingAs($autenticado, 'api')
            ->getJson('/api/usuarios?page=1&per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('total', 5)
            ->assertJsonStructure(['data' => [['id', 'nombre', 'email']], 'total']);
    }

    public function test_busca_por_nombre_o_email_sin_distinguir_mayusculas(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create(['nombre' => 'Autenticado', 'email' => 'yo@example.com']);
        $porNombre = MntUsuario::factory()->create(['nombre' => 'Carlos Pérez', 'email' => 'cperez@example.com']);
        $porEmail = MntUsuario::factory()->create(['nombre' => 'Otra Persona', 'email' => 'carlota@example.com']);
        MntUsuario::factory()->create(['nombre' => 'Ana López', 'email' => 'ana@example.com']);

        $ids = $this->actingAs($autenticado, 'api')
            ->getJson('/api/usuarios?search=CARLO')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->json('data.*.id');

        $this->assertEqualsCanonicalizing([$porNombre->id, $porEmail->id], $ids);
    }

    public function test_busca_sin_distinguir_tildes_en_ningun_sentido(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create(['nombre' => 'Autenticado', 'email' => 'yo@example.com']);
        $conTilde = MntUsuario::factory()->create(['nombre' => 'José Martínez', 'email' => 'jmartinez@example.com']);
        $sinTilde = MntUsuario::factory()->create(['nombre' => 'Jose Martinez', 'email' => 'jose.m@example.com']);
        MntUsuario::factory()->create(['nombre' => 'Ana López', 'email' => 'ana@example.com']);

        foreach (['jose martinez', 'JOSÉ MARTÍNEZ', 'Martínez'] as $termino) {
            $ids = $this->actingAs($autenticado, 'api')
                ->getJson('/api/usuarios?search=' . urlencode($termino))
                ->assertOk()
                ->json('data.*.id');

            $this->assertEqualsCanonicalizing([$conTilde->id, $sinTilde->id], $ids, "Búsqueda: {$termino}");
        }
    }

    /**
     * "0" es un término válido: con empty() se trataba como vacío y ?search=0 devolvía todos los registros.
     */
    public function test_busca_el_termino_cero(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create(['nombre' => 'Autenticado', 'email' => 'yo@example.com']);
        $conCero = MntUsuario::factory()->create(['nombre' => 'Agente Especial', 'email' => 'agente007@example.com']);
        MntUsuario::factory()->create(['nombre' => 'Ana López', 'email' => 'ana@example.com']);

        $ids = $this->actingAs($autenticado, 'api')
            ->getJson('/api/usuarios?search=0')
            ->assertOk()
            ->json('data.*.id');

        $this->assertSame([$conCero->id], $ids);
    }

    /**
     * El trait recorta el término sin depender del middleware TrimStrings, que solo actúa en HTTP:
     * desde un Job o un comando, " ana " no encontraba a "Ana López".
     */
    public function test_recorta_el_termino_fuera_de_http(): void
    {
        $ana = MntUsuario::factory()->create(['nombre' => 'Ana López', 'email' => 'ana@example.com']);
        MntUsuario::factory()->create(['nombre' => 'Carlos Pérez', 'email' => 'cperez@example.com']);

        foreach ([' ana', 'ana ', "\tana\n"] as $termino) {
            $resultado = app(UsuarioService::class)->paginar(1, 10, $termino);

            $this->assertSame([$ana->id], $resultado['data']->pluck('id')->all(), 'Búsqueda: ' . json_encode($termino));
        }
    }

    /**
     * `%`, `_`, `!` (el carácter de escape) y `\` se buscan como texto: sin escaparlos, ?search=_
     * coincidía con todos los registros.
     */
    public function test_busca_los_comodines_como_texto_literal(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create(['nombre' => 'Autenticado', 'email' => 'yo@example.com']);
        $conGuion = MntUsuario::factory()->create(['nombre' => 'Guion Bajo', 'email' => 'guion_bajo@example.com']);
        $conPorcentaje = MntUsuario::factory()->create(['nombre' => 'Cien % Seguro', 'email' => 'cien@example.com']);
        $conBarra = MntUsuario::factory()->create(['nombre' => 'Barra \\ Invertida', 'email' => 'barra@example.com']);
        $conExclamacion = MntUsuario::factory()->create(['nombre' => '¡Hola! Mundo', 'email' => 'hola@example.com']);
        MntUsuario::factory()->create(['nombre' => 'Ana López', 'email' => 'ana@example.com']);

        $casos = ['_' => $conGuion, '%' => $conPorcentaje, '\\' => $conBarra, '!' => $conExclamacion];

        foreach ($casos as $termino => $esperado) {
            $ids = $this->actingAs($autenticado, 'api')
                ->getJson('/api/usuarios?search=' . urlencode($termino))
                ->assertOk()
                ->json('data.*.id');

            $this->assertSame([$esperado->id], $ids, "Búsqueda: {$termino}");
        }
    }

    public function test_sin_resultados_devuelve_lista_vacia(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create(['nombre' => 'Autenticado', 'email' => 'yo@example.com']);

        $this->actingAs($autenticado, 'api')
            ->getJson('/api/usuarios?search=inexistente')
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonCount(0, 'data');
    }

    public function test_no_expone_la_contrasena(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();

        $this->actingAs($autenticado, 'api')
            ->getJson('/api/usuarios')
            ->assertOk()
            ->assertJsonMissingPath('data.0.password');
    }

    public function test_acepta_los_limites_de_paginacion_y_la_busqueda_vacia(): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();
        MntUsuario::factory()->count(2)->create();

        $this->actingAs($autenticado, 'api')
            ->getJson('/api/usuarios?page=1&per_page=100&search=')
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonCount(3, 'data');
    }

    /**
     * Una regla del FormRequest por caso. Sin validar, ?search[]=x respondía 500
     * y ?per_page=100000 devolvía la tabla completa.
     */
    public static function parametrosInvalidos(): array
    {
        return [
            'página no numérica'   => ['page=abc', 'page', 'La página debe ser un número entero'],
            'página cero'          => ['page=0', 'page', 'La página debe ser mayor o igual a 1'],
            'por página negativo'  => ['per_page=-5', 'per_page', 'La cantidad por página debe ser mayor o igual a 1'],
            'por página sin tope'  => ['per_page=101', 'per_page', 'La cantidad por página no puede superar 100'],
            'búsqueda como lista'  => ['search[]=x', 'search', 'La búsqueda debe ser texto'],
            'búsqueda muy larga'   => ['search=' . str_repeat('a', 256), 'search', 'La búsqueda no puede superar 255 caracteres'],
        ];
    }

    #[DataProvider('parametrosInvalidos')]
    public function test_responde_422_si_los_parametros_no_son_validos(string $query, string $campo, string $mensaje): void
    {
        $autenticado = MntUsuario::factory()->admin()->create();

        $this->actingAs($autenticado, 'api')
            ->getJson("/api/usuarios?{$query}")
            ->assertStatus(422)
            ->assertJson(['status' => 422, 'codigo' => 'VALIDACION', 'message' => $mensaje])
            ->assertJsonPath("errors.{$campo}.0", $mensaje);
    }
}
