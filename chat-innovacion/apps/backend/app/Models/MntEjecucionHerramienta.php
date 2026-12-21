<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MntEjecucionHerramienta extends Model
{
    public const ESTADO_EJECUTADA            = 'ejecutada';
    public const ESTADO_BLOQUEADA            = 'bloqueada';
    public const ESTADO_ESPERANDO_APROBACION = 'esperando_aprobacion';
    public const ESTADO_RECHAZADA            = 'rechazada';
    public const ESTADO_ERROR                = 'error';

    protected $table = 'mnt_ejecucion_herramienta';

    protected $fillable = [
        'ejecucion_id',
        'aprobacion_id',
        'tool_call_id',
        'herramienta_nombre',
        'tipo_herramienta',
        'argumentos',
        'resultado',
        'estado',
        'duracion_ms',
        'codigo_error',
    ];

    protected function casts(): array
    {
        return [
            'argumentos'  => 'array',
            'resultado'   => 'array',
            'duracion_ms' => 'integer',
        ];
    }
}
