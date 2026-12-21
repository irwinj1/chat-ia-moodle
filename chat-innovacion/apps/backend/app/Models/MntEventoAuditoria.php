<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property array<string, mixed>|null $metadatos
 * @property Carbon|null $created_at
 */
class MntEventoAuditoria extends Model
{
    public $timestamps = false;

    protected $table = 'mnt_evento_auditoria';

    protected $fillable = [
        'usuario_id',
        'accion',
        'recurso_tipo',
        'recurso_id',
        'metadatos',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'metadatos'  => 'array',
            'created_at' => 'datetime',
        ];
    }
}
