<?php

namespace App\Services\Agente;

use App\Exceptions\ApiException;
use App\Models\CtlAgente;
use App\Models\CtlAgenteVersion;
use App\Models\CtlGrupo;
use App\Models\MntUsuario;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Agentes disponibles para conversar, control de acceso por grupos y composición del prompt.
 */
class AgenteService
{
    public function __construct(
        private readonly AgenteVersionService $versiones,
    ) {}

    /** @return Collection<int, CtlAgente> */
    public function activos(): Collection
    {
        return CtlAgente::query()->where('activo', true)->orderBy('nombre')->get();
    }

    /** @return Collection<int, CtlAgente> */
    public function catalogoCompleto(): Collection
    {
        return CtlAgente::query()
            ->with(['versionActiva', 'grupos:id,nombre,slug,activo'])
            ->orderBy('nombre')
            ->get();
    }

    /**
     * ADMIN ve todos los activos; USUARIO ve los generales (sin grupo) + los de sus grupos activos.
     *
     * @return Collection<int, CtlAgente>
     */
    public function permitidosPara(int $usuarioId): Collection
    {
        $usuario = $this->usuario($usuarioId);

        if ($usuario->esAdmin()) {
            return $this->activos();
        }

        $gruposUsuario = $usuario->grupos()->where('ctl_grupo.activo', true)->pluck('ctl_grupo.id');

        return CtlAgente::query()
            ->where('activo', true)
            ->where(function ($query) use ($gruposUsuario): void {
                $query->whereDoesntHave('grupos');

                if ($gruposUsuario->isNotEmpty()) {
                    $query->orWhereHas('grupos', static function ($sub) use ($gruposUsuario): void {
                        $sub->whereIn('ctl_grupo.id', $gruposUsuario)->where('ctl_grupo.activo', true);
                    });
                }
            })
            ->orderBy('nombre')
            ->get();
    }

    /** @throws ApiException 404 si no existe, 422 si está inactivo, 403 si no pertenece a sus grupos */
    public function autorizar(int $usuarioId, int $agenteId): CtlAgente
    {
        $usuario = $this->usuario($usuarioId);
        $agente = $this->encontrarActivo($agenteId);

        if ($usuario->esAdmin() || ! $agente->grupos()->exists()) {
            return $agente;
        }

        $gruposUsuario = $usuario->grupos()->where('ctl_grupo.activo', true)->pluck('ctl_grupo.id');
        $tieneAcceso = $gruposUsuario->isNotEmpty()
            && $agente->grupos()->whereIn('ctl_grupo.id', $gruposUsuario)->where('ctl_grupo.activo', true)->exists();

        if (! $tieneAcceso) {
            throw new ApiException('No tienes acceso a este asistente', 403, 'AGENTE_NO_AUTORIZADO');
        }

        return $agente;
    }

    public function actualizarEstado(int $id, bool $activo): CtlAgente
    {
        $agente = CtlAgente::query()->find($id);

        if ($agente === null) {
            throw new ApiException('El agente solicitado no existe', 404, 'AGENTE_NO_ENCONTRADO');
        }

        $agente->update(['activo' => $activo]);

        return $agente->fresh();
    }

    /** @throws ApiException 404 si no existe, 422 si está inactivo */
    public function encontrarActivo(int $id): CtlAgente
    {
        $agente = CtlAgente::find($id);

        if ($agente === null) {
            throw new ApiException('El agente solicitado no existe', 404, 'AGENTE_NO_ENCONTRADO');
        }

        if (! $agente->activo) {
            throw new ApiException('El agente solicitado no está disponible', 422, 'AGENTE_INACTIVO');
        }

        return $agente;
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos, ?int $actorId = null): CtlAgente
    {
        return DB::transaction(function () use ($datos, $actorId): CtlAgente {
            $grupoIds = is_array($datos['grupo_ids'] ?? null) ? $datos['grupo_ids'] : [];

            if ($grupoIds !== []) {
                $ids = array_values(array_unique(array_map('intval', $grupoIds)));
                if (CtlGrupo::whereIn('id', $ids)->count() !== count($ids)) {
                    throw new ApiException('Uno o más grupos no existen', 422, 'GRUPO_NO_ENCONTRADO');
                }
            }

            $agente = CtlAgente::create([
                'external_id'    => isset($datos['external_id']) && trim((string) $datos['external_id']) !== '' ? trim((string) $datos['external_id']) : null,
                'nombre'         => trim((string) $datos['nombre']),
                'descripcion'    => trim((string) $datos['descripcion']),
                'prompt_sistema' => (string) $datos['prompt_sistema'],
                'modelo_id'      => $datos['modelo_id'] ?? null,
                'temperatura'    => $datos['temperatura'] ?? 0.70,
                'max_tokens'     => $datos['max_tokens'] ?? null,
                'herramientas'   => $datos['herramientas'] ?? [],
                'activo'         => $datos['activo'] ?? true,
            ]);

            $this->versiones->publicarSiguiente((int) $agente->id, [
                'archivos'  => $datos['archivos'] ?? [],
                'grupo_ids' => $grupoIds,
            ], $actorId);

            return $agente->fresh(['versionActiva', 'grupos:id,nombre,slug,activo']);
        });
    }

    /**
     * Compone el prompt efectivo combinando `prompt_sistema` y los archivos `.md`/`.json`
     * adjuntos a la versión activa del agente.
     */
    public function promptEfectivo(?CtlAgente $agente, ?CtlAgenteVersion $version = null): string
    {
        $base = $version->prompt_sistema ?? $agente->prompt_sistema ?? (string) config('chat.prompt_sistema');
        $archivos = $version->archivos ?? [];

        if ($archivos === []) {
            return $base;
        }

        $bloques = [];

        foreach ($archivos as $archivo) {
            if (! is_array($archivo)) {
                continue;
            }
            $nombre = is_string($archivo['nombre'] ?? null) ? trim($archivo['nombre']) : '';
            $contenido = is_string($archivo['contenido'] ?? null) ? trim($archivo['contenido']) : '';
            // `perfil-agente.json` almacena metadatos administrativos de inventario, no instrucciones para el modelo
            if ($nombre === 'perfil-agente.json') {
                continue;
            }
            if ($nombre !== '' && $contenido !== '') {
                $bloques[] = "--- Documento de comportamiento: {$nombre} ---\n{$contenido}";
            }
        }

        if ($bloques === []) {
            return $base;
        }

        return trim($base) === '' ? implode("\n\n", $bloques) : rtrim($base) . "\n\n" . implode("\n\n", $bloques);
    }

    private function usuario(int $usuarioId): MntUsuario
    {
        $usuario = MntUsuario::find($usuarioId);

        if ($usuario === null) {
            throw new ApiException('El usuario no existe', 404, 'USUARIO_NO_ENCONTRADO');
        }

        return $usuario;
    }
}

