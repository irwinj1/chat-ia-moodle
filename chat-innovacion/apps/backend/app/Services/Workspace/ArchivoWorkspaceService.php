<?php

namespace App\Services\Workspace;

use App\Exceptions\ApiException;
use App\Models\CtlAgente;
use App\Models\MntArchivoWorkspace;
use App\Services\Auditoria\AuditoriaService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Archivos privados del docente en su workspace.
 * Aislamiento estricto por usuario_id y almacenamiento privado fuera de public/.
 */
class ArchivoWorkspaceService
{
    private const EXTENSIONES_PERMITIDAS = ['txt', 'md', 'csv', 'json', 'pdf', 'docx', 'xlsx'];

    private const EXTENSIONES_TEXTO = ['txt', 'md', 'csv', 'json'];

    private const MAX_EXTRACTO_CARACTERES = 20000;

    public function __construct(private readonly AuditoriaService $auditoria) {}

    /** @return Collection<int, MntArchivoWorkspace> */
    public function listar(int $usuarioId, ?int $agenteId = null): Collection
    {
        $query = MntArchivoWorkspace::query()
            ->where('usuario_id', $usuarioId)
            ->orderByDesc('id');

        if ($agenteId !== null) {
            $query->where('agente_id', $agenteId);
        }

        return $query->get();
    }

    public function guardar(
        int $usuarioId,
        string $nombreOriginal,
        string $mimeType,
        string $contenidoBinario,
        ?int $agenteId = null,
    ): MntArchivoWorkspace {
        $nombreLimpio = basename(str_replace('\\', '/', trim($nombreOriginal)));
        $extension = strtolower(pathinfo($nombreLimpio, PATHINFO_EXTENSION));

        if ($nombreLimpio === '' || ! in_array($extension, self::EXTENSIONES_PERMITIDAS, true)) {
            throw new ApiException(
                'Tipo de archivo no permitido en el workspace',
                422,
                'WORKSPACE_ARCHIVO_NO_PERMITIDO',
            );
        }

        $tamano = strlen($contenidoBinario);
        $maxBytes = max(1024, (int) config('chat.workspace_max_archivo_bytes', 5242880));

        if ($tamano <= 0 || $tamano > $maxBytes) {
            throw new ApiException(
                'El archivo excede el tamaño máximo permitido',
                422,
                'WORKSPACE_ARCHIVO_TAMANO_INVALIDO',
            );
        }

        $maxArchivos = max(1, (int) config('chat.workspace_max_archivos_usuario', 50));
        $existentes = MntArchivoWorkspace::query()->where('usuario_id', $usuarioId)->count();

        if ($existentes >= $maxArchivos) {
            throw new ApiException(
                'Alcanzaste el límite de archivos permitidos en tu workspace',
                422,
                'WORKSPACE_LIMITE_ARCHIVOS',
            );
        }

        if ($agenteId !== null && ! CtlAgente::query()->whereKey($agenteId)->exists()) {
            throw new ApiException('El agente indicado no existe', 404, 'AGENTE_NO_ENCONTRADO');
        }

        $ruta = sprintf('workspace/u_%d/%s.%s', $usuarioId, Str::uuid()->toString(), $extension);
        Storage::disk('local')->put($ruta, $contenidoBinario);

        $extracto = null;

        if (in_array($extension, self::EXTENSIONES_TEXTO, true)) {
            $texto = mb_convert_encoding($contenidoBinario, 'UTF-8', 'UTF-8');
            $extracto = Str::limit(trim($texto), self::MAX_EXTRACTO_CARACTERES, '');
        }

        $archivo = MntArchivoWorkspace::query()->create([
            'usuario_id'      => $usuarioId,
            'agente_id'       => $agenteId,
            'nombre_original' => Str::limit($nombreLimpio, 200, ''),
            'ruta_storage'    => $ruta,
            'mime_type'       => Str::limit(trim($mimeType) !== '' ? $mimeType : 'application/octet-stream', 120, ''),
            'tamano_bytes'    => $tamano,
            'sha256'          => hash('sha256', $contenidoBinario),
            'extracto_texto'  => $extracto,
        ]);

        $this->auditoria->registrar($usuarioId, 'workspace.archivo.subido', 'archivo_workspace', $archivo->id, [
            'nombre'       => $archivo->nombre_original,
            'tamano_bytes' => $archivo->tamano_bytes,
            'agente_id'    => $agenteId,
        ]);

        return $archivo;
    }

    public function verDelUsuario(int $usuarioId, int $archivoId): MntArchivoWorkspace
    {
        $archivo = MntArchivoWorkspace::query()
            ->where('usuario_id', $usuarioId)
            ->whereKey($archivoId)
            ->first();

        if ($archivo === null) {
            throw new ApiException('El archivo no existe', 404, 'WORKSPACE_ARCHIVO_NO_ENCONTRADO');
        }

        return $archivo;
    }

    public function leerContenidoTexto(int $usuarioId, int $archivoId): string
    {
        $archivo = $this->verDelUsuario($usuarioId, $archivoId);

        if ($archivo->extracto_texto !== null) {
            return $archivo->extracto_texto;
        }

        throw new ApiException(
            'Este archivo no contiene texto plano legible directamente',
            422,
            'WORKSPACE_ARCHIVO_SIN_TEXTO',
        );
    }

    public function eliminar(int $usuarioId, int $archivoId): void
    {
        $archivo = $this->verDelUsuario($usuarioId, $archivoId);
        Storage::disk('local')->delete($archivo->ruta_storage);
        $archivo->delete();

        $this->auditoria->registrar($usuarioId, 'workspace.archivo.eliminado', 'archivo_workspace', $archivoId);
    }
}
