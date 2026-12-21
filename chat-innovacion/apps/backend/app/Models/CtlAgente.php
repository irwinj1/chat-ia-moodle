<?php

namespace App\Models;

use Database\Factories\CtlAgenteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Agente: prompt de sistema con parámetros de inferencia.
 */
class CtlAgente extends Model
{
    /** @use HasFactory<CtlAgenteFactory> */
    use HasFactory;

    protected $table = 'ctl_agente';

    protected $fillable = [
        'external_id',
        'nombre',
        'descripcion',
        'prompt_sistema',
        'modelo_id',
        'temperatura',
        'max_tokens',
        'herramientas',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'temperatura'  => 'float',
            'max_tokens'   => 'integer',
            'herramientas' => 'array',
            'activo'       => 'boolean',
        ];
    }

    /**
     * Modelo preferido del agente; el usuario puede elegir otro de los permitidos.
     *
     * @return BelongsTo<CtlModeloIa, $this>
     */
    public function modelo(): BelongsTo
    {
        return $this->belongsTo(CtlModeloIa::class, 'modelo_id');
    }

    /** @return HasOne<CtlAgenteVersion, $this> */
    public function versionActiva(): HasOne
    {
        return $this->hasOne(CtlAgenteVersion::class, 'agente_id')
            ->whereNotNull('publicado_at')
            ->orderByDesc('version');
    }

    /**
     * Grupos que restringen el acceso al agente. Si no tiene ninguno asignado,
     * el agente es general y está disponible para todos los usuarios autenticados.
     *
     * @return BelongsToMany<CtlGrupo, $this>
     */
    public function grupos(): BelongsToMany
    {
        return $this->belongsToMany(CtlGrupo::class, 'mnt_grupo_agente', 'agente_id', 'grupo_id')
            ->withPivot('asignado_en');
    }
}
