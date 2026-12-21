<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property array<int, array<string, mixed>>|null $mensajes_contexto
 * @property Carbon|null $iniciado_at
 * @property Carbon|null $finalizado_at
 * @property Carbon|null $created_at
 */
class MntEjecucionAgente extends Model
{
    public const ESTADO_PENDIENTE            = 'pendiente';
    public const ESTADO_EN_EJECUCION         = 'en_ejecucion';
    public const ESTADO_ESPERANDO_APROBACION = 'esperando_aprobacion';
    public const ESTADO_COMPLETADA           = 'completada';
    public const ESTADO_CANCELADA            = 'cancelada';
    public const ESTADO_FALLIDA              = 'fallida';

    protected $table = 'mnt_ejecucion_agente';

    protected $fillable = [
        'usuario_id',
        'conversacion_id',
        'agente_id',
        'version_agente_id',
        'modelo_id',
        'estado',
        'mensaje_entrada',
        'respuesta_final',
        'mensajes_contexto',
        'iteraciones',
        'llamadas_herramienta',
        'tokens_prompt',
        'tokens_respuesta',
        'id_peticion_proxy',
        'codigo_error',
        'iniciado_at',
        'finalizado_at',
    ];

    protected $hidden = [
        'mensajes_contexto',
    ];

    protected function casts(): array
    {
        return [
            'mensajes_contexto'    => 'array',
            'iteraciones'          => 'integer',
            'llamadas_herramienta' => 'integer',
            'tokens_prompt'        => 'integer',
            'tokens_respuesta'     => 'integer',
            'iniciado_at'          => 'datetime',
            'finalizado_at'        => 'datetime',
        ];
    }

    /** @return BelongsTo<CtlAgente, $this> */
    public function agente(): BelongsTo
    {
        return $this->belongsTo(CtlAgente::class, 'agente_id');
    }

    /** @return BelongsTo<CtlModeloIa, $this> */
    public function modelo(): BelongsTo
    {
        return $this->belongsTo(CtlModeloIa::class, 'modelo_id');
    }

    /** @return HasMany<MntEjecucionHerramienta, $this> */
    public function pasos(): HasMany
    {
        return $this->hasMany(MntEjecucionHerramienta::class, 'ejecucion_id')->orderBy('id');
    }

    /** @return HasMany<MntAprobacionEjecucion, $this> */
    public function aprobaciones(): HasMany
    {
        return $this->hasMany(MntAprobacionEjecucion::class, 'ejecucion_id')->orderBy('id');
    }
}
