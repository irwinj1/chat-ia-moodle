<?php

namespace Tests\Feature\Chat;

use App\Models\CtlModeloIa;
use App\Models\MntConversacion;
use App\Models\MntMensaje;
use App\Models\MntUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatArchivosTest extends TestCase
{
    use RefreshDatabase;

    private MntUsuario $usuario;

    private CtlModeloIa $modelo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = MntUsuario::factory()->create();
        $this->modelo = CtlModeloIa::factory()->create(['clave_modelo' => 'ollama/qwen2.5:7b']);
        $this->usuario->modelos()->attach($this->modelo->id, ['otorgado_en' => now()]);
    }

    private function conversacion(): MntConversacion
    {
        return MntConversacion::factory()->create([
            'usuario_id' => $this->usuario->id,
            'agente_id'  => null,
            'modelo_id'  => $this->modelo->id,
        ]);
    }

    private function falsearProveedor(string $texto = 'Análisis completado'): void
    {
        $sse = 'data: ' . json_encode(['choices' => [['delta' => ['content' => $texto]]]]) . "\n\n"
            . 'data: ' . json_encode(['choices' => [], 'usage' => ['prompt_tokens' => 45, 'completion_tokens' => 12]]) . "\n\n"
            . "data: [DONE]\n\n";

        Http::fake(['*/chat/completions' => Http::response($sse, 200)]);
    }

    /** @param array<string, string> $archivos */
    private function construirZip(array $archivos): string
    {
        $local = '';
        $central = '';
        $offset = 0;

        foreach ($archivos as $nombre => $contenido) {
            $comp = (string) gzdeflate($contenido);
            $crc = crc32($contenido);
            $cLen = strlen($comp);
            $uLen = strlen($contenido);
            $nLen = strlen($nombre);

            $lh = pack('VvvvvvVVVvv', 0x04034B50, 20, 0, 8, 0, 0, $crc, $cLen, $uLen, $nLen, 0) . $nombre . $comp;
            $cd = pack('VvvvvvvVVVvvvvvVV', 0x02014B50, 20, 20, 0, 8, 0, 0, $crc, $cLen, $uLen, $nLen, 0, 0, 0, 0, 0, $offset) . $nombre;

            $local .= $lh;
            $central .= $cd;
            $offset += strlen($lh);
        }

        return $local . $central . pack('VvvvvVVv', 0x06054B50, 0, 0, count($archivos), count($archivos), strlen($central), $offset, 0);
    }

    public function test_envia_csv_a_la_ia_y_expone_solo_metadatos(): void
    {
        $this->falsearProveedor('Total: 350.');
        $conv = $this->conversacion();
        $csv = UploadedFile::fake()->createWithContent('ventas.csv', "mes,monto\nenero,150\nfebrero,200\n");

        $res = $this->actingAs($this->usuario, 'api')->post("/api/conversaciones/{$conv->id}/mensajes", [
            'contenido'  => 'Calcula el total',
            'buscar_web' => 'false',
            'archivos'   => [$csv],
        ]);

        $res->assertOk();
        $this->assertStringContainsString('Total: 350.', $res->streamedContent());

        Http::assertSent(function ($req) {
            $msgs = $req['messages'];
            $ultimo = end($msgs);

            return is_array($ultimo) && str_contains($ultimo['content'], 'febrero,200');
        });

        $list = $this->actingAs($this->usuario, 'api')->getJson("/api/conversaciones/{$conv->id}/mensajes")->assertOk();
        $list->assertJsonPath('data.0.archivos_adjuntos.0.nombre', 'ventas.csv');
        $this->assertArrayNotHasKey('extracto', $list->json('data.0.archivos_adjuntos.0'));
    }

    public function test_extrae_docx_xlsx_y_pdf_sin_texto_adicional(): void
    {
        $this->falsearProveedor('Documentos procesados.');
        $conv = $this->conversacion();

        $docx = UploadedFile::fake()->createWithContent('plan.docx', $this->construirZip([
            'word/document.xml' => '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Plan 2027</w:t></w:r></w:p></w:body></w:document>',
        ]));
        $xlsx = UploadedFile::fake()->createWithContent('datos.xlsx', $this->construirZip([
            'xl/sharedStrings.xml'     => '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Rubro</t></si></sst>',
            'xl/worksheets/sheet1.xml' => '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row><c t="s"><v>0</v></c><c><v>9800</v></c></row></sheetData></worksheet>',
        ]));
        $streamPdf = (string) gzcompress("BT\n/F1 12 Tf\n(Informe Final 2026) Tj\nET");
        $pdf = UploadedFile::fake()->createWithContent('informe.pdf', "%PDF-1.4\nstream\n{$streamPdf}\nendstream\n%%EOF");

        $res = $this->actingAs($this->usuario, 'api')->post("/api/conversaciones/{$conv->id}/mensajes", [
            'archivos' => [$docx, $xlsx, $pdf],
        ]);

        $res->assertOk();
        $res->streamedContent();

        $msg = MntMensaje::where('rol', MntMensaje::ROL_USUARIO)->firstOrFail();
        $this->assertSame('Analiza los archivos adjuntos.', $msg->contenido);
        $this->assertSame('Análisis: plan.docx', $conv->fresh()->titulo);

        Http::assertSent(function ($req) {
            $msgs = $req['messages'];
            $ultimo = end($msgs);
            $txt = is_array($ultimo) ? (string) ($ultimo['content'] ?? '') : '';

            return str_contains($txt, 'Plan 2027')
                && str_contains($txt, 'Rubro | 9800')
                && str_contains($txt, 'Informe Final 2026');
        });
    }

    public function test_rechaza_formato_no_permitido_con_422(): void
    {
        $conv = $this->conversacion();
        $exe = UploadedFile::fake()->createWithContent('app.exe', 'MZ');

        $this->actingAs($this->usuario, 'api')
            ->postJson("/api/conversaciones/{$conv->id}/mensajes", ['contenido' => 'Analiza', 'archivos' => [$exe]])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'CHAT_ARCHIVO_NO_PERMITIDO');

        Http::assertNothingSent();
    }
}
