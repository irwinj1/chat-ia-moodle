<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<int, mixed>|null $herramientas
 * @property array<int, mixed>|null $archivos
 */
class CtlAgenteVersion extends Model
{
    protected $table = 'ctl_agente_version';

    protected $fillable = [
        'agente_id',
        'version',
        'nombre',
        'descripcion',
        'prompt_sistema',
        'modelo_id',
        'modelo_origen',
        'temperatura',
        'max_tokens',
        'herramientas',
        'archivos',
        'creado_por',
        'publicado_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'temperatura' => 'float',
            'max_tokens' => 'integer',
            'herramientas' => 'array',
            'archivos' => 'array',
            'publicado_at' => 'datetime',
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
}
