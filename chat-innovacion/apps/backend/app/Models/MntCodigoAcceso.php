<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Código de un solo uso para entrar sin contraseña.
 *
 * Las fechas se anotan porque PHPStan no deduce los casts del método
 * `casts()` y daría "Cannot call method isFuture() on string".
 *
 * @property int $id
 * @property int $usuario_id
 * @property string $codigo_hash
 * @property \Illuminate\Support\Carbon $expira_en
 * @property \Illuminate\Support\Carbon|null $usado_en
 * @property int $intentos
 * @property string|null $ip
 * @property \Illuminate\Support\Carbon $created_at
 */
class MntCodigoAcceso extends Model
{
    use HasFactory;

    protected $table = 'mnt_codigo_acceso';

    public const UPDATED_AT = null;

    protected $fillable = [
        'usuario_id',
        'codigo_hash',
        'expira_en',
        'usado_en',
        'intentos',
        'ip',
    ];

    /** El hash nunca sale en una respuesta */
    protected $hidden = ['codigo_hash'];

    protected function casts(): array
    {
        return [
            'expira_en' => 'datetime',
            'usado_en'  => 'datetime',
            'intentos'  => 'integer',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(MntUsuario::class, 'usuario_id');
    }

    public function estaVigente(): bool
    {
        return $this->usado_en === null && $this->expira_en->isFuture();
    }
}
