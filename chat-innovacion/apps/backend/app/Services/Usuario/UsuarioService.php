<?php

namespace App\Services\Usuario;

use App\Exceptions\ApiException;
use App\Exceptions\ReglaNegocioException;
use App\Mail\CuentaActivadaMail;
use App\Models\CtlRol;
use App\Models\MntUsuario;
use App\Services\Auditoria\AuditoriaService;
use App\Services\Grupo\GrupoService;
use App\Services\ModeloIa\ModeloIaService;
use App\Services\ProxyIa\LiteLlmVirtualKeyService;
use App\Services\Rol\RolService;
use App\Traits\Paginable;
use App\Traits\Search;
use Illuminate\Support\Facades\Mail;

class UsuarioService
{
    use Paginable, Search;

    public function __construct(
        private readonly LiteLlmVirtualKeyService $liteLlmVirtualKeys,
        private readonly RolService $roles,
        private readonly ModeloIaService $modelos,
        private readonly GrupoService $grupos,
        private readonly AuditoriaService $auditoria,
    ) {}

    private array $camposBusqueda = ['nombre', 'email'];

    public function paginar(int $page, int $perPage, string $search, ?string $estadoRegistro = null): array
    {
        $query = MntUsuario::query()
            ->with(['roles:id,codigo,nombre,activo', 'permisosDirectos:id,codigo,nombre,modulo']);

        if ($estadoRegistro !== null && trim($estadoRegistro) !== '') {
            $query->where('estado_registro', trim($estadoRegistro));
        }

        $query = $this->aplicarSearch($query, $search, $this->camposBusqueda);
        $query->orderByRaw("CASE WHEN estado_registro = 'pendiente' THEN 0 ELSE 1 END")
            ->orderByDesc('id');

        return $this->paginarQuery($query, $page, $perPage);
    }

    public function encontrar(int $id): MntUsuario
    {
        return MntUsuario::query()
            ->with(['roles:id,codigo,nombre,activo', 'permisosDirectos:id,codigo,nombre,modulo'])
            ->findOrFail($id);
    }

    public function configurarLiteLlmVirtualKey(int $id, ?string $virtualKey, bool $validar = false): bool
    {
        $usuario = $this->encontrar($id);
        $configured = $this->liteLlmVirtualKeys->asignar($usuario, $virtualKey, $validar);

        $this->auditoria->registrar($id, $configured ? 'usuario.litellm_key.configurada' : 'usuario.litellm_key.revocada', 'usuario', $usuario->id);

        return $configured;
    }

    public function estadoLiteLlmVirtualKey(int $id): bool
    {
        return $this->liteLlmVirtualKeys->tieneConfigurada($this->encontrar($id));
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos, ?int $idActor = null): MntUsuario
    {
        $rolIds = isset($datos['rol_ids']) && is_array($datos['rol_ids']) ? $datos['rol_ids'] : null;
        $permisoIds = isset($datos['permiso_ids']) && is_array($datos['permiso_ids']) ? $datos['permiso_ids'] : null;
        unset($datos['rol_ids'], $datos['permiso_ids']);

        $actor = $idActor !== null ? MntUsuario::query()->find($idActor) : null;
        $actorEsAdmin = $actor === null || $actor->esAdmin();

        if (($datos['rol'] ?? MntUsuario::ROL_USUARIO) === MntUsuario::ROL_ADMIN && ! $actorEsAdmin) {
            throw new ApiException('Solo un administrador puede crear una cuenta con rol Administrador', 403, 'REQUIERE_ADMIN');
        }

        $datos['estado_registro'] = MntUsuario::ESTADO_APROBADO;
        $datos['aprobado_por'] = $idActor;
        $datos['aprobado_at'] = now();

        $usuario = MntUsuario::create($datos);

        if ($rolIds !== null || $permisoIds !== null) {
            $this->roles->sincronizarAccesosDeUsuario($usuario, $rolIds, $permisoIds, $actorEsAdmin);
        } else {
            $this->roles->sincronizarRolLegacy($usuario, (string) ($usuario->rol ?? MntUsuario::ROL_USUARIO));
        }

        return $this->encontrar($usuario->id);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  int|null  $idActor  quien ejecuta la acción; necesario para impedir
     *                             que un administrador se degrade a sí mismo
     */
    public function actualizar(int $id, array $datos, ?int $idActor = null): MntUsuario
    {
        $usuario = $this->encontrar($id);
        $actor = $idActor !== null ? MntUsuario::query()->find($idActor) : null;
        $actorEsAdmin = $actor === null || $actor->esAdmin();

        $rolIds = array_key_exists('rol_ids', $datos) && is_array($datos['rol_ids']) ? $datos['rol_ids'] : null;
        $permisoIds = array_key_exists('permiso_ids', $datos) && is_array($datos['permiso_ids']) ? $datos['permiso_ids'] : null;
        unset($datos['rol_ids'], $datos['permiso_ids']);

        // Eliminar password del update si viene vacío. Laravel convierte "" en null
        // (ConvertEmptyStringsToNull), así que isset() no lo detectaría
        if (empty($datos['password'])) {
            unset($datos['password']);
        }

        if (array_key_exists('rol', $datos) && $datos['rol'] === MntUsuario::ROL_ADMIN && ! $actorEsAdmin) {
            throw new ApiException('Solo un administrador puede asignar el rol Administrador', 403, 'REQUIERE_ADMIN');
        }

        $this->protegerAlActor($usuario, $datos, $rolIds, $idActor);

        if ($datos !== []) {
            $usuario->update($datos);
        }

        if ($rolIds !== null || $permisoIds !== null) {
            $this->roles->sincronizarAccesosDeUsuario($usuario, $rolIds, $permisoIds, $actorEsAdmin);
        } elseif (array_key_exists('rol', $datos)) {
            $this->roles->sincronizarRolLegacy($usuario, (string) $datos['rol']);
        }

        return $this->encontrar($usuario->id);
    }

    /**
     * Aprueba una solicitud de registro pendiente, asigna roles/permisos/modelos/grupos,
     * activa la cuenta y envía el correo de activación al usuario.
     *
     * @param  array{
     *   rol_ids?: array<int, int>,
     *   permiso_ids?: array<int, int>,
     *   modelo_ids?: array<int, int>,
     *   grupo_ids?: array<int, int>,
     *   virtual_key?: ?string
     * }  $datos
     */
    public function aprobarSolicitud(int $usuarioId, int $actorId, array $datos): MntUsuario
    {
        $usuario = $this->encontrar($usuarioId);
        $actor = MntUsuario::query()->findOrFail($actorId);

        if ($usuario->estado_registro !== MntUsuario::ESTADO_PENDIENTE) {
            throw new ReglaNegocioException(
                'Solo se pueden aprobar solicitudes en estado pendiente',
                'SOLICITUD_NO_PENDIENTE',
            );
        }

        $rolIds = isset($datos['rol_ids']) && is_array($datos['rol_ids']) ? $datos['rol_ids'] : [];
        $permisoIds = isset($datos['permiso_ids']) && is_array($datos['permiso_ids']) ? $datos['permiso_ids'] : [];

        if ($rolIds === []) {
            $rolDefecto = CtlRol::query()->where('codigo', CtlRol::CODIGO_USUARIO)->first();
            if ($rolDefecto !== null) {
                $rolIds = [$rolDefecto->id];
            }
        }

        $rolesAsignados = $this->roles->sincronizarAccesosDeUsuario(
            $usuario,
            $rolIds !== [] ? $rolIds : null,
            $permisoIds,
            $actor->esAdmin(),
        );

        if (isset($datos['modelo_ids']) && is_array($datos['modelo_ids'])) {
            $this->modelos->asignar($usuario->id, $datos['modelo_ids']);
        }

        if (isset($datos['grupo_ids']) && is_array($datos['grupo_ids'])) {
            $this->grupos->sincronizarGruposDeUsuario($usuario->id, $datos['grupo_ids']);
        }

        if (array_key_exists('virtual_key', $datos) && $datos['virtual_key'] !== null && trim($datos['virtual_key']) !== '') {
            $this->liteLlmVirtualKeys->asignar($usuario, $datos['virtual_key']);
        }

        $usuario->update([
            'estado_registro' => MntUsuario::ESTADO_APROBADO,
            'activo'          => true,
            'aprobado_por'    => $actorId,
            'aprobado_at'     => now(),
            'motivo_rechazo'  => null,
        ]);

        $nombresRoles = $rolesAsignados->pluck('nombre')->map(static fn ($n): string => (string) $n)->all();
        Mail::to($usuario->email)->send(new CuentaActivadaMail($usuario->nombre, $nombresRoles));

        $this->auditoria->registrar($actorId, 'usuario.solicitud.aprobada', 'usuario', $usuario->id, [
            'roles'      => $rolesAsignados->pluck('codigo')->all(),
            'permisos'   => count($permisoIds),
            'modelo_ids' => $datos['modelo_ids'] ?? [],
            'grupo_ids'  => $datos['grupo_ids'] ?? [],
        ]);

        return $this->encontrar($usuario->id);
    }

    /**
     * Rechaza una solicitud pendiente dejando la cuenta inactiva. El correo podrá
     * volver a solicitar registro en el futuro.
     */
    public function rechazarSolicitud(int $usuarioId, int $actorId, ?string $motivo = null): MntUsuario
    {
        $usuario = $this->encontrar($usuarioId);

        if ($usuario->estado_registro !== MntUsuario::ESTADO_PENDIENTE) {
            throw new ReglaNegocioException(
                'Solo se pueden rechazar solicitudes en estado pendiente',
                'SOLICITUD_NO_PENDIENTE',
            );
        }

        $motivoLimpio = $motivo !== null && trim($motivo) !== '' ? trim($motivo) : null;

        $usuario->update([
            'estado_registro' => MntUsuario::ESTADO_RECHAZADO,
            'activo'          => false,
            'aprobado_por'    => $actorId,
            'aprobado_at'     => now(),
            'motivo_rechazo'  => $motivoLimpio,
        ]);

        $this->auditoria->registrar($actorId, 'usuario.solicitud.rechazada', 'usuario', $usuario->id, [
            'motivo' => $motivoLimpio,
        ]);

        return $this->encontrar($usuario->id);
    }

    /**
     * Un administrador no puede quitarse a sí mismo el rol ni desactivarse.
     *
     * @param  array<string, mixed>  $datos
     * @param  array<int, int>|null  $rolIds
     */
    private function protegerAlActor(MntUsuario $usuario, array $datos, ?array $rolIds, ?int $idActor): void
    {
        if ($idActor === null || $usuario->id !== $idActor) {
            return;
        }

        if (array_key_exists('rol', $datos) && $datos['rol'] !== MntUsuario::ROL_ADMIN && $usuario->esAdmin()) {
            throw new ReglaNegocioException(
                'No puedes quitarte a ti mismo el rol de administrador',
                'ROL_PROPIO_NO_MODIFICABLE',
            );
        }

        if ($rolIds !== null && $usuario->esAdmin()) {
            $mantieneAdmin = CtlRol::query()
                ->whereIn('id', $rolIds)
                ->where('codigo', CtlRol::CODIGO_ADMIN)
                ->exists();

            if (! $mantieneAdmin) {
                throw new ReglaNegocioException(
                    'No puedes quitarte a ti mismo el rol de administrador',
                    'ROL_PROPIO_NO_MODIFICABLE',
                );
            }
        }

        if (array_key_exists('activo', $datos) && ! $datos['activo']) {
            throw new ReglaNegocioException(
                'No puedes desactivar tu propia cuenta',
                'USUARIO_PROPIO_NO_DESACTIVABLE',
            );
        }
    }

    /**
     * @param  int  $idActor  usuario que ejecuta la acción; lo pasa el Controller (o el Job)
     */
    public function eliminar(int $id, int $idActor): void
    {
        $usuario = $this->encontrar($id);

        if ($usuario->id === $idActor) {
            throw new ReglaNegocioException('No puedes eliminar tu propio usuario', 'USUARIO_PROPIO_NO_ELIMINABLE');
        }

        $usuario->delete();
    }
}
