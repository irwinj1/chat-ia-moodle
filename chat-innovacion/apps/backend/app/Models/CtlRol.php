<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Catálogo de roles institucionales con soporte multi-rol por usuario.
 */
class CtlRol extends Model
{
    public const CODIGO_ADMIN = 'ADMIN';

    public const CODIGO_COORDINADOR_CARRERA = 'COORDINADOR_CARRERA';

    public const CODIGO_DOCENTE = 'DOCENTE';

    public const CODIGO_ESTUDIANTE = 'ESTUDIANTE';

    public const CODIGO_USUARIO = 'USUARIO';

    protected $table = 'ctl_rol';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'es_sistema',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'es_sistema' => 'boolean',
            'activo'     => 'boolean',
        ];
    }

    /** @return BelongsToMany<CtlPermiso, $this> */
    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(CtlPermiso::class, 'mnt_rol_permiso', 'rol_id', 'permiso_id');
    }

    /** @return BelongsToMany<MntUsuario, $this> */
    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(MntUsuario::class, 'mnt_usuario_rol', 'rol_id', 'usuario_id')
            ->withPivot('asignado_en');
    }
}
