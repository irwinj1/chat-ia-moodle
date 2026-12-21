<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Grupo institucional para segmentar el acceso a agentes (ej. Docentes, Estudiantes).
 */
class CtlGrupo extends Model
{
    protected $table = 'ctl_grupo';

    protected $fillable = [
        'nombre',
        'slug',
        'descripcion',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    /** @return BelongsToMany<MntUsuario, $this> */
    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(MntUsuario::class, 'mnt_usuario_grupo', 'grupo_id', 'usuario_id')
            ->withPivot('asignado_en');
    }

    /** @return BelongsToMany<CtlAgente, $this> */
    public function agentes(): BelongsToMany
    {
        return $this->belongsToMany(CtlAgente::class, 'mnt_grupo_agente', 'grupo_id', 'agente_id')
            ->withPivot('asignado_en');
    }
}
