<?php

namespace App\Models;

use Database\Factories\MntConversacionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Hilo de conversación entre un usuario y un agente.
 */
class MntConversacion extends Model
{
    /** @use HasFactory<MntConversacionFactory> */
    use HasFactory;

    protected $table = 'mnt_conversacion';

    protected $fillable = [
        'usuario_id',
        'agente_id',
        'modelo_id',
        'titulo',
        'archivada',
    ];

    protected function casts(): array
    {
        return [
            'archivada' => 'boolean',
        ];
    }

    /** @return BelongsTo<MntUsuario, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(MntUsuario::class, 'usuario_id');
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

    /** @return HasMany<MntMensaje, $this> */
    public function mensajes(): HasMany
    {
        return $this->hasMany(MntMensaje::class, 'conversacion_id');
    }
}
