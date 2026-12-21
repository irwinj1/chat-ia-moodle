<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property array<string, mixed> $argumentos
 * @property array<string, mixed>|null $resultado
 * @property Carbon|null $resuelto_at
 * @property Carbon|null $created_at
 */
class MntAprobacionEjecucion extends Model
{
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_APROBADA  = 'aprobada';
    public const ESTADO_RECHAZADA = 'rechazada';
    public const ESTADO_EJECUTADA = 'ejecutada';
    public const ESTADO_FALLIDA   = 'fallida';

    protected $table = 'mnt_aprobacion_ejecucion';

    protected $fillable = [
        'usuario_id',
        'ejecucion_id',
        'herramienta_nombre',
        'tool_call_id',
        'resumen',
        'argumentos',
        'estado',
        'resuelto_por',
        'resuelto_at',
        'motivo_rechazo',
        'resultado',
    ];

    protected function casts(): array
    {
        return [
            'argumentos'  => 'array',
            'resultado'   => 'array',
            'resuelto_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<MntEjecucionAgente, $this> */
    public function ejecucion(): BelongsTo
    {
        return $this->belongsTo(MntEjecucionAgente::class, 'ejecucion_id');
    }
}
