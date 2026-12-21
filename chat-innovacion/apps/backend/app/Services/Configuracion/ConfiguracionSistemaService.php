<?php

namespace App\Services\Configuracion;

use App\Exceptions\ApiException;
use App\Models\CtlConfiguracionSistema;
use App\Services\Auditoria\AuditoriaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Identidad visual y textos personalizables de la plataforma (logo principal,
 * nombre de institución, imagen y textos del login/registro).
 */
class ConfiguracionSistemaService
{
    public const DISK = 'local';

    public const DIR = 'apariencia';

    public function __construct(
        private readonly AuditoriaService $auditoria,
    ) {}

    public function obtener(): CtlConfiguracionSistema
    {
        $config = CtlConfiguracionSistema::query()->first();

        if ($config === null) {
            $config = CtlConfiguracionSistema::query()->create(CtlConfiguracionSistema::DEFAULTS);
        }

        return $config;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(
        array $datos,
        ?UploadedFile $logoPrincipal,
        ?UploadedFile $loginImagen,
        int $actorId,
    ): CtlConfiguracionSistema {
        $config = $this->obtener();

        $camposTexto = [
            'nombre_plataforma',
            'nombre_institucion',
            'login_panel_titulo',
            'login_panel_subtitulo',
            'login_form_titulo',
            'login_form_subtitulo',
            'login_boton_texto',
            'registro_form_titulo',
            'registro_form_subtitulo',
        ];

        $cambios = [];
        foreach ($camposTexto as $campo) {
            if (array_key_exists($campo, $datos) && is_string($datos[$campo])) {
                $valor = trim($datos[$campo]);
                if ($valor !== '') {
                    $cambios[$campo] = $valor;
                }
            }
        }

        if (! empty($datos['eliminar_logo_principal'])) {
            $this->borrarArchivo($config->logo_principal_path);
            $cambios['logo_principal_path'] = null;
        }

        if (! empty($datos['eliminar_login_imagen'])) {
            $this->borrarArchivo($config->login_imagen_path);
            $cambios['login_imagen_path'] = null;
        }

        if ($logoPrincipal !== null) {
            $this->borrarArchivo($config->logo_principal_path);
            $cambios['logo_principal_path'] = $this->guardarImagen($logoPrincipal, 'logo');
        }

        if ($loginImagen !== null) {
            $this->borrarArchivo($config->login_imagen_path);
            $cambios['login_imagen_path'] = $this->guardarImagen($loginImagen, 'login');
        }

        if ($cambios !== []) {
            $config->update($cambios);
        }

        $this->auditoria->registrar($actorId, 'sistema.apariencia.actualizada', 'configuracion_sistema', $config->id, [
            'campos' => array_keys($cambios),
        ]);

        return $config->fresh();
    }

    /**
     * Resuelve la ruta absoluta del disco y el MIME de un activo de apariencia.
     *
     * @return array{path: string, mime: string}
     */
    public function resolverImagen(string $tipo): array
    {
        $config = $this->obtener();

        $relativo = match ($tipo) {
            'logo'  => $config->logo_principal_path,
            'login' => $config->login_imagen_path,
            default => throw new ApiException('Tipo de imagen no válido', 404, 'IMAGEN_NO_ENCONTRADA'),
        };

        if (! is_string($relativo) || $relativo === '' || ! Storage::disk(self::DISK)->exists($relativo)) {
            throw new ApiException('Imagen no configurada', 404, 'IMAGEN_NO_ENCONTRADA');
        }

        $absoluto = Storage::disk(self::DISK)->path($relativo);
        $mime = Storage::disk(self::DISK)->mimeType($relativo) ?: 'application/octet-stream';

        return ['path' => $absoluto, 'mime' => $mime];
    }

    private function guardarImagen(UploadedFile $archivo, string $prefijo): string
    {
        $ext = strtolower($archivo->guessExtension() ?: $archivo->getClientOriginalExtension() ?: 'png');
        if (! in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
            $ext = 'png';
        }

        $nombre = sprintf('%s_%s.%s', $prefijo, Str::random(16), $ext);
        $ruta = $archivo->storeAs(self::DIR, $nombre, self::DISK);

        if (! is_string($ruta) || $ruta === '') {
            throw new ApiException('No se pudo guardar la imagen', 500, 'ERROR_GUARDANDO_IMAGEN');
        }

        return $ruta;
    }

    private function borrarArchivo(?string $ruta): void
    {
        if (is_string($ruta) && $ruta !== '' && Storage::disk(self::DISK)->exists($ruta)) {
            Storage::disk(self::DISK)->delete($ruta);
        }
    }
}
