<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MntMoodleOperacion extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_EXECUTING = 'executing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_FAILED = 'failed';

    protected $table = 'mnt_moodle_operacion';

    protected $fillable = [
        'usuario_id',
        'instance_key',
        'operation_type',
        'idempotency_key',
        'payload',
        'status',
        'approved_by',
        'approved_at',
        'result',
        'error_code',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'result' => 'array',
            'approved_at' => 'datetime',
        ];
    }
}
