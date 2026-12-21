<?php

namespace App\Models;

use Database\Factories\MntUsuarioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class MntUsuario extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<MntUsuarioFactory> */
    use HasFactory;

    public const ROL_ADMIN = 'ADMIN';

    public const ROL_USUARIO = 'USUARIO';

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_APROBADO = 'aprobado';

    public const ESTADO_RECHAZADO = 'rechazado';

    protected $table = 'mnt_usuario';

    protected $fillable = [
        'nombre',
        'email',
        'password',
        'rol',
        'activo',
        'estado_registro',
        'aprobado_por',
        'aprobado_at',
        'motivo_rechazo',
    ];

    protected $hidden = [
        'password',
        'litellm_virtual_key',
    ];

    protected function casts(): array
    {
        return [
            'password'            => 'hashed',
            'activo'              => 'boolean',
            'aprobado_at'         => 'datetime',
            'litellm_virtual_key' => 'encrypted',
        ];
    }

    public function esAdmin(): bool
    {
        if ($this->rol === self::ROL_ADMIN) {
            return true;
        }

        if ($this->relationLoaded('roles')) {
            return $this->roles->contains(fn (CtlRol $r): bool => $r->activo && $r->codigo === CtlRol::CODIGO_ADMIN);
        }

        return $this->roles()
            ->where('activo', true)
            ->where('codigo', CtlRol::CODIGO_ADMIN)
            ->exists();
    }

    public function estaAprobado(): bool
    {
        return ($this->estado_registro ?? self::ESTADO_APROBADO) === self::ESTADO_APROBADO;
    }

    public function puedeIngresar(): bool
    {
        return (bool) $this->activo && $this->estaAprobado();
    }

    /**
     * Códigos de roles activos del usuario (incluye compatibilidad con la columna `rol`).
     *
     * @return array<int, string>
     */
    public function codigosRoles(): array
    {
        $codigos = $this->relationLoaded('roles')
            ? $this->roles->where('activo', true)->pluck('codigo')->all()
            : $this->roles()->where('activo', true)->pluck('codigo')->all();

        if (is_string($this->rol) && $this->rol !== '') {
            $codigos[] = $this->rol;
        }

        return array_values(array_unique(array_map('strval', $codigos)));
    }

    /**
     * Códigos de permisos efectivos del usuario (ADMIN recibe todos; el resto la
     * unión de permisos de sus roles activos + permisos directos asignados).
     *
     * @return array<int, string>
     */
    public function permisosEfectivos(): array
    {
        if ($this->esAdmin()) {
            $todos = CtlPermiso::query()->pluck('codigo')->all();

            return $todos !== []
                ? array_values(array_unique(array_map('strval', $todos)))
                : [
                    CtlPermiso::DASHBOARD_VER,
                    CtlPermiso::USUARIOS_VER,
                    CtlPermiso::USUARIOS_CREAR,
                    CtlPermiso::USUARIOS_EDITAR,
                    CtlPermiso::USUARIOS_ELIMINAR,
                    CtlPermiso::USUARIOS_APROBAR,
                    CtlPermiso::USUARIOS_VIRTUAL_KEY,
                    CtlPermiso::ROLES_GESTIONAR,
                    CtlPermiso::MODELOS_GESTIONAR,
                    CtlPermiso::AGENTES_GESTIONAR,
                    CtlPermiso::GRUPOS_GESTIONAR,
                    CtlPermiso::AUDITORIA_VER_TODOS,
                    CtlPermiso::MOODLE_USAR,
                    CtlPermiso::APARIENCIA_GESTIONAR,
                ];
        }

        $porRoles = CtlPermiso::query()
            ->whereHas('roles', function ($q): void {
                $q->where('ctl_rol.activo', true)
                    ->whereHas('usuarios', fn ($u) => $u->where('mnt_usuario.id', $this->id));
            })
            ->pluck('codigo')
            ->all();

        $directos = $this->relationLoaded('permisosDirectos')
            ? $this->permisosDirectos->pluck('codigo')->all()
            : $this->permisosDirectos()->pluck('codigo')->all();

        return array_values(array_unique(array_map('strval', [...$porRoles, ...$directos])));
    }

    public function tienePermiso(string $permiso): bool
    {
        if ($this->esAdmin()) {
            return true;
        }

        return in_array($permiso, $this->permisosEfectivos(), true);
    }

    /** @param array<int, string> $permisos */
    public function tieneAlgunPermiso(array $permisos): bool
    {
        if ($this->esAdmin()) {
            return true;
        }

        $efectivos = $this->permisosEfectivos();

        foreach ($permisos as $permiso) {
            if (in_array($permiso, $efectivos, true)) {
                return true;
            }
        }

        return false;
    }

    /** @return BelongsToMany<CtlRol, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(CtlRol::class, 'mnt_usuario_rol', 'usuario_id', 'rol_id')
            ->withPivot('asignado_en');
    }

    /** @return BelongsToMany<CtlPermiso, $this> */
    public function permisosDirectos(): BelongsToMany
    {
        return $this->belongsToMany(CtlPermiso::class, 'mnt_usuario_permiso', 'usuario_id', 'permiso_id')
            ->withPivot('asignado_en');
    }

    /**
     * Modelos de IA asignados explícitamente. Un ADMIN no necesita filas aquí:
     * ModeloIaService le devuelve todos los modelos activos.
     *
     * @return BelongsToMany<CtlModeloIa, $this>
     */
    public function modelos(): BelongsToMany
    {
        return $this->belongsToMany(CtlModeloIa::class, 'mnt_usuario_modelo', 'usuario_id', 'modelo_id')
            ->withPivot('otorgado_en');
    }

    /** @return BelongsToMany<CtlGrupo, $this> */
    public function grupos(): BelongsToMany
    {
        return $this->belongsToMany(CtlGrupo::class, 'mnt_usuario_grupo', 'usuario_id', 'grupo_id')
            ->withPivot('asignado_en');
    }

    /** @return HasMany<MntConversacion, $this> */
    public function conversaciones(): HasMany
    {
        return $this->hasMany(MntConversacion::class, 'usuario_id');
    }

    // ── JWTSubject ──────────────────────────────────────────────

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [];
    }
}
