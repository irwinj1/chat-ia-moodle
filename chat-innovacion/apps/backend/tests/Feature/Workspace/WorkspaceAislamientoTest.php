<?php

namespace Tests\Feature\Workspace;

use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkspaceAislamientoTest extends TestCase
{
    use RefreshDatabase;

    public function test_aislamiento_estricto_de_archivos_y_extensiones_prohibidas(): void
    {
        Storage::fake('local');
        $docenteA = MntUsuario::factory()->create();
        $docenteB = MntUsuario::factory()->create();

        // Extensión peligrosa bloqueada
        $phpFile = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');
        $this->actingAs($docenteA, 'api')
            ->post('/api/workspace/archivos', ['archivo' => $phpFile])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'WORKSPACE_ARCHIVO_NO_PERMITIDO');

        // Archivo válido de texto
        $txtFile = UploadedFile::fake()->createWithContent('rubrica.md', '# Rubrica de Historia');
        $subida = $this->actingAs($docenteA, 'api')
            ->post('/api/workspace/archivos', ['archivo' => $txtFile]);
        $subida->assertCreated()->assertJsonPath('data.tiene_texto', true);
        $archivoId = $subida->json('data.id');

        // Docente A puede leer texto
        $this->actingAs($docenteA, 'api')
            ->getJson("/api/workspace/archivos/{$archivoId}/texto")
            ->assertOk()
            ->assertJsonPath('data.texto', '# Rubrica de Historia');

        // Docente B no ve ni puede leer ni eliminar el archivo de Docente A
        $this->actingAs($docenteB, 'api')->getJson('/api/workspace/archivos')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($docenteB, 'api')->getJson("/api/workspace/archivos/{$archivoId}/texto")->assertNotFound();
        $this->actingAs($docenteB, 'api')->deleteJson("/api/workspace/archivos/{$archivoId}")->assertNotFound();

        // Docente A elimina su propio archivo
        $this->actingAs($docenteA, 'api')->deleteJson("/api/workspace/archivos/{$archivoId}")->assertNoContent();
    }

    public function test_aislamiento_estricto_de_memoria_entre_docentes(): void
    {
        $docenteA = MntUsuario::factory()->create();
        $docenteB = MntUsuario::factory()->create();

        $creada = $this->actingAs($docenteA, 'api')->postJson('/api/workspace/memorias', [
            'clave'     => 'estilo_rubrica',
            'contenido' => 'Usar escala de 0 a 10 con evidencias.',
            'categoria' => 'evaluacion',
        ]);
        $creada->assertCreated();
        $memoriaId = $creada->json('data.id');

        $this->actingAs($docenteA, 'api')->getJson('/api/workspace/memorias?q=escala')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($docenteB, 'api')->getJson('/api/workspace/memorias')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($docenteB, 'api')->deleteJson("/api/workspace/memorias/{$memoriaId}")->assertNotFound();
        $this->actingAs($docenteA, 'api')->deleteJson("/api/workspace/memorias/{$memoriaId}")->assertNoContent();
    }
}
