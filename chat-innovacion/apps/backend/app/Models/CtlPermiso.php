<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Permisos atómicos del sistema (RBAC).
 */
class CtlPermiso extends Model
{
    public const DASHBOARD_VER = 'dashboard.ver';

    public const USUARIOS_VER = 'usuarios.ver';

    public const USUARIOS_CREAR = 'usuarios.crear';

    public const USUARIOS_EDITAR = 'usuarios.editar';

    public const USUARIOS_ELIMINAR = 'usuarios.eliminar';

    public const USUARIOS_APROBAR = 'usuarios.aprobar';

    public const USUARIOS_VIRTUAL_KEY = 'usuarios.virtual_key';

    public const ROLES_GESTIONAR = 'roles.gestionar';

    public const MODELOS_GESTIONAR = 'modelos.gestionar';

    public const AGENTES_GESTIONAR = 'agentes.gestionar';

    public const GRUPOS_GESTIONAR = 'grupos.gestionar';

    public const AUDITORIA_VER_TODOS = 'auditoria.ver_todos';

    public const MOODLE_USAR = 'moodle.usar';

    public const APARIENCIA_GESTIONAR = 'apariencia.gestionar';

    protected $table = 'ctl_permiso';

    protected $fillable = [
        'codigo',
        'nombre',
        'modulo',
        'descripcion',
    ];

    /** @return BelongsToMany<CtlRol, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(CtlRol::class, 'mnt_rol_permiso', 'permiso_id', 'rol_id');
    }

    /** @return BelongsToMany<MntUsuario, $this> */
    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(MntUsuario::class, 'mnt_usuario_permiso', 'permiso_id', 'usuario_id')
            ->withPivot('asignado_en');
    }
}
