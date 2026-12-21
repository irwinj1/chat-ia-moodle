<?php

namespace App\Services\Rol;

use App\Exceptions\ApiException;
use App\Exceptions\ReglaNegocioException;
use App\Models\CtlPermiso;
use App\Models\CtlRol;
use App\Models\MntUsuario;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Gestión de roles institucionales, catálogo de permisos y asignaciones RBAC.
 */
class RolService
{
    /** @return Collection<int, CtlRol> */
    public function listarRoles(): Collection
    {
        return CtlRol::query()
            ->with(['permisos:id,codigo,nombre,modulo'])
            ->withCount('usuarios')
            ->orderByDesc('es_sistema')
            ->orderBy('nombre')
            ->get();
    }

    /** @return Collection<int, CtlPermiso> */
    public function listarPermisos(): Collection
    {
        return CtlPermiso::query()
            ->orderBy('modulo')
            ->orderBy('codigo')
            ->get();
    }

    public function encontrar(int $rolId): CtlRol
    {
        $rol = CtlRol::query()
            ->with(['permisos:id,codigo,nombre,modulo'])
            ->withCount('usuarios')
            ->find($rolId);

        if ($rol === null) {
            throw new ApiException('El rol solicitado no existe', 404, 'ROL_NO_ENCONTRADO');
        }

        return $rol;
    }

    /**
     * @param  array{nombre: string, codigo?: ?string, descripcion?: ?string, activo?: bool, permiso_ids?: array<int, int>}  $datos
     */
    public function crear(array $datos): CtlRol
    {
        $nombre = trim($datos['nombre']);
        $codigoBase = isset($datos['codigo']) && trim((string) $datos['codigo']) !== ''
            ? (string) $datos['codigo']
            : $nombre;
        $codigo = strtoupper(Str::slug($codigoBase, '_'));

        if ($codigo === '') {
            throw new ReglaNegocioException('El código del rol no es válido', 'ROL_CODIGO_INVALIDO');
        }

        if (CtlRol::query()->where('codigo', $codigo)->exists()) {
            throw new ReglaNegocioException('Ya existe un rol con ese código', 'ROL_DUPLICADO');
        }

        $rol = CtlRol::query()->create([
            'codigo'      => $codigo,
            'nombre'      => $nombre,
            'descripcion' => isset($datos['descripcion']) ? trim((string) $datos['descripcion']) : null,
            'es_sistema'  => false,
            'activo'      => $datos['activo'] ?? true,
        ]);

        if (isset($datos['permiso_ids'])) {
            $this->sincronizarPermisosDeRol($rol->id, $datos['permiso_ids']);
        }

        return $this->encontrar($rol->id);
    }

    /**
     * @param  array{nombre?: string, descripcion?: ?string, activo?: bool, permiso_ids?: array<int, int>}  $datos
     */
    public function actualizar(int $rolId, array $datos): CtlRol
    {
        $rol = $this->encontrar($rolId);

        if ($rol->codigo === CtlRol::CODIGO_ADMIN && array_key_exists('activo', $datos) && ! $datos['activo']) {
            throw new ReglaNegocioException('No puedes desactivar el rol de administrador', 'ROL_ADMIN_PROTEGIDO');
        }

        $cambios = [];

        if (isset($datos['nombre'])) {
            $cambios['nombre'] = trim($datos['nombre']);
        }

        if (array_key_exists('descripcion', $datos)) {
            $cambios['descripcion'] = $datos['descripcion'] !== null ? trim((string) $datos['descripcion']) : null;
        }

        if (array_key_exists('activo', $datos)) {
            $cambios['activo'] = (bool) $datos['activo'];
        }

        if ($cambios !== []) {
            $rol->update($cambios);
        }

        if (array_key_exists('permiso_ids', $datos) && is_array($datos['permiso_ids'])) {
            $this->sincronizarPermisosDeRol($rol->id, $datos['permiso_ids']);
        }

        return $this->encontrar($rol->id);
    }

    public function eliminar(int $rolId): void
    {
        $rol = $this->encontrar($rolId);

        if ($rol->es_sistema) {
            throw new ReglaNegocioException('No puedes eliminar un rol base del sistema', 'ROL_SISTEMA_PROTEGIDO');
        }

        $rol->delete();
    }

    /**
     * @param  array<int, int>  $permisoIds
     */
    public function sincronizarPermisosDeRol(int $rolId, array $permisoIds): CtlRol
    {
        $rol = $this->encontrar($rolId);

        if ($rol->codigo === CtlRol::CODIGO_ADMIN) {
            throw new ReglaNegocioException(
                'El rol Administrador conserva siempre todos los permisos del sistema',
                'ROL_ADMIN_PROTEGIDO',
            );
        }

        $ids = array_values(array_unique(array_map('intval', $permisoIds)));
        $existentes = CtlPermiso::query()->whereIn('id', $ids)->pluck('id')->all();

        if (count($existentes) !== count($ids)) {
            throw new ApiException('Uno o más permisos no existen', 422, 'PERMISO_NO_ENCONTRADO');
        }

        $rol->permisos()->sync($existentes);

        return $this->encontrar($rol->id);
    }

    /**
     * Sincroniza roles múltiples y permisos directos de un usuario, manteniendo
     * la columna heredada `mnt_usuario.rol` alineada con el rol ADMIN.
     *
     * @param  array<int, int>|null  $rolIds
     * @param  array<int, int>|null  $permisoIds
     * @return Collection<int, CtlRol>
     */
    public function sincronizarAccesosDeUsuario(
        MntUsuario $usuario,
        ?array $rolIds,
        ?array $permisoIds,
        bool $actorEsAdmin,
    ): Collection {
        if ($rolIds !== null) {
            $ids = array_values(array_unique(array_map('intval', $rolIds)));
            $roles = CtlRol::query()->whereIn('id', $ids)->where('activo', true)->get();

            if ($roles->count() !== count($ids)) {
                throw new ApiException('Uno o más roles no existen o están inactivos', 422, 'ROL_NO_ENCONTRADO');
            }

            $contieneAdmin = $roles->contains(fn (CtlRol $r): bool => $r->codigo === CtlRol::CODIGO_ADMIN);

            if ($contieneAdmin && ! $actorEsAdmin) {
                throw new ApiException('Solo un administrador puede asignar el rol Administrador', 403, 'REQUIERE_ADMIN');
            }

            $pivot = [];
            foreach ($ids as $rid) {
                $pivot[$rid] = ['asignado_en' => now()];
            }
            $usuario->roles()->sync($pivot);

            $nuevoRolLegacy = $contieneAdmin ? MntUsuario::ROL_ADMIN : MntUsuario::ROL_USUARIO;
            if ($usuario->rol !== $nuevoRolLegacy) {
                $usuario->update(['rol' => $nuevoRolLegacy]);
            }
        }

        if ($permisoIds !== null) {
            $pIds = array_values(array_unique(array_map('intval', $permisoIds)));
            $permisos = CtlPermiso::query()->whereIn('id', $pIds)->get();

            if ($permisos->count() !== count($pIds)) {
                throw new ApiException('Uno o más permisos no existen', 422, 'PERMISO_NO_ENCONTRADO');
            }

            if (! $actorEsAdmin) {
                $privilegiados = [CtlPermiso::ROLES_GESTIONAR, CtlPermiso::USUARIOS_APROBAR];
                $intentaEscalar = $permisos->contains(fn (CtlPermiso $p): bool => in_array($p->codigo, $privilegiados, true));
                if ($intentaEscalar) {
                    throw new ApiException('Solo un administrador puede asignar permisos administrativos críticos', 403, 'REQUIERE_ADMIN');
                }
            }

            $pivotPermisos = [];
            foreach ($pIds as $pid) {
                $pivotPermisos[$pid] = ['asignado_en' => now()];
            }
            $usuario->permisosDirectos()->sync($pivotPermisos);
        }

        return $usuario->roles()->where('activo', true)->get();
    }

    /**
     * Asocia al usuario el rol base equivalente a la columna legacy `mnt_usuario.rol`.
     */
    public function sincronizarRolLegacy(MntUsuario $usuario, string $rolLegacy): void
    {
        $codigo = $rolLegacy === MntUsuario::ROL_ADMIN
            ? CtlRol::CODIGO_ADMIN
            : CtlRol::CODIGO_USUARIO;

        $rol = CtlRol::query()->where('codigo', $codigo)->first();

        if ($rol === null) {
            return;
        }

        if ($rolLegacy === MntUsuario::ROL_ADMIN) {
            $usuario->roles()->syncWithoutDetaching([$rol->id => ['asignado_en' => now()]]);

            return;
        }

        $rolAdmin = CtlRol::query()->where('codigo', CtlRol::CODIGO_ADMIN)->first();
        if ($rolAdmin !== null) {
            $usuario->roles()->detach($rolAdmin->id);
        }

        if (! $usuario->roles()->exists()) {
            $usuario->roles()->syncWithoutDetaching([$rol->id => ['asignado_en' => now()]]);
        }
    }
}
