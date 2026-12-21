<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MntMemoriaAgente extends Model
{
    protected $table = 'mnt_memoria_agente';

    protected $fillable = [
        'usuario_id',
        'agente_id',
        'clave',
        'contenido',
        'categoria',
    ];
}
