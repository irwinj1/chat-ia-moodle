<?php

namespace App\Services\Grupo;

use App\Exceptions\ApiException;
use App\Models\CtlAgente;
use App\Models\CtlGrupo;
use App\Models\MntUsuario;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Administración de grupos institucionales y sus asignaciones de agentes y usuarios.
 */
class GrupoService
{
    /** @return Collection<int, CtlGrupo> */
    public function listar(): Collection
    {
        return CtlGrupo::query()
            ->with(['agentes:id,nombre,activo', 'usuarios:id,nombre,email'])
            ->withCount(['agentes', 'usuarios'])
            ->orderBy('nombre')
            ->get();
    }

    /** @param array{nombre: string, slug?: ?string, descripcion?: ?string, activo?: bool} $datos */
    public function crear(array $datos): CtlGrupo
    {
        $nombre = trim($datos['nombre']);
        $slugBase = isset($datos['slug']) && trim((string) $datos['slug']) !== ''
            ? Str::slug((string) $datos['slug'])
            : Str::slug($nombre);

        if ($slugBase === '') {
            throw new ApiException('El identificador (slug) del grupo no es válido', 422, 'SLUG_INVALIDO');
        }

        if (CtlGrupo::where('slug', $slugBase)->exists()) {
            throw new ApiException('Ya existe un grupo con ese identificador', 422, 'GRUPO_DUPLICADO');
        }

        $grupo = CtlGrupo::create([
            'nombre'      => $nombre,
            'slug'        => $slugBase,
            'descripcion' => isset($datos['descripcion']) ? trim((string) $datos['descripcion']) : null,
            'activo'      => $datos['activo'] ?? true,
        ]);

        return $this->cargarRelaciones($grupo);
    }

    /** @param array{nombre?: string, descripcion?: ?string, activo?: bool} $datos */
    public function actualizar(int $grupoId, array $datos): CtlGrupo
    {
        $grupo = $this->encontrar($grupoId);

        if (isset($datos['nombre'])) {
            $datos['nombre'] = trim($datos['nombre']);
        }

        if (array_key_exists('descripcion', $datos) && $datos['descripcion'] !== null) {
            $datos['descripcion'] = trim($datos['descripcion']);
        }

        $grupo->update($datos);

        return $this->cargarRelaciones($grupo->fresh());
    }

    public function eliminar(int $grupoId): void
    {
        $this->encontrar($grupoId)->delete();
    }

    /** @param array<int, int> $agenteIds */
    public function sincronizarAgentes(int $grupoId, array $agenteIds): CtlGrupo
    {
        $grupo = $this->encontrar($grupoId);
        $ids = array_values(array_unique(array_map('intval', $agenteIds)));
        $existentes = CtlAgente::whereIn('id', $ids)->pluck('id');

        if ($existentes->count() !== count($ids)) {
            throw new ApiException('Uno o más agentes no existen', 422, 'AGENTE_NO_ENCONTRADO');
        }

        $ahora = now();
        $grupo->agentes()->sync(
            $existentes->mapWithKeys(static fn (int $id): array => [$id => ['asignado_en' => $ahora]])->all()
        );

        return $this->cargarRelaciones($grupo->fresh());
    }

    /** @param array<int, int> $usuarioIds */
    public function sincronizarUsuarios(int $grupoId, array $usuarioIds): CtlGrupo
    {
        $grupo = $this->encontrar($grupoId);
        $ids = array_values(array_unique(array_map('intval', $usuarioIds)));
        $existentes = MntUsuario::whereIn('id', $ids)->pluck('id');

        if ($existentes->count() !== count($ids)) {
            throw new ApiException('Uno o más usuarios no existen', 422, 'USUARIO_NO_ENCONTRADO');
        }

        $ahora = now();
        $grupo->usuarios()->sync(
            $existentes->mapWithKeys(static fn (int $id): array => [$id => ['asignado_en' => $ahora]])->all()
        );

        return $this->cargarRelaciones($grupo->fresh());
    }

    /** @return Collection<int, CtlGrupo> */
    public function gruposDeUsuario(int $usuarioId): Collection
    {
        return $this->encontrarUsuario($usuarioId)
            ->grupos()
            ->withCount(['agentes', 'usuarios'])
            ->orderBy('nombre')
            ->get();
    }

    /**
     * @param  array<int, int>  $grupoIds
     * @return Collection<int, CtlGrupo>
     */
    public function sincronizarGruposDeUsuario(int $usuarioId, array $grupoIds): Collection
    {
        $usuario = $this->encontrarUsuario($usuarioId);
        $ids = array_values(array_unique(array_map('intval', $grupoIds)));
        $existentes = CtlGrupo::whereIn('id', $ids)->pluck('id');

        if ($existentes->count() !== count($ids)) {
            throw new ApiException('Uno o más grupos no existen', 422, 'GRUPO_NO_ENCONTRADO');
        }

        $ahora = now();
        $usuario->grupos()->sync(
            $existentes->mapWithKeys(static fn (int $id): array => [$id => ['asignado_en' => $ahora]])->all()
        );

        return $this->gruposDeUsuario($usuarioId);
    }

    private function cargarRelaciones(CtlGrupo $grupo): CtlGrupo
    {
        return $grupo->load(['agentes:id,nombre,activo', 'usuarios:id,nombre,email'])
            ->loadCount(['agentes', 'usuarios']);
    }

    private function encontrar(int $grupoId): CtlGrupo
    {
        $grupo = CtlGrupo::find($grupoId);

        if ($grupo === null) {
            throw new ApiException('El grupo solicitado no existe', 404, 'GRUPO_NO_ENCONTRADO');
        }

        return $grupo;
    }

    private function encontrarUsuario(int $usuarioId): MntUsuario
    {
        $usuario = MntUsuario::find($usuarioId);

        if ($usuario === null) {
            throw new ApiException('El usuario solicitado no existe', 404, 'USUARIO_NO_ENCONTRADO');
        }

        return $usuario;
    }
}
