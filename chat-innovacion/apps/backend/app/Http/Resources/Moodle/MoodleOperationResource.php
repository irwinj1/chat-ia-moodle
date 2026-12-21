<?php

namespace App\Http\Resources\Moodle;

use App\Models\MntMoodleOperacion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MntMoodleOperacion */
class MoodleOperationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'instance_key' => $this->instance_key,
            'type' => $this->operation_type,
            'status' => $this->status,
            'plan' => $this->payload,
            'result' => $this->result,
            'approved_at' => $this->approved_at !== null
                ? \Illuminate\Support\Carbon::parse($this->approved_at)->toIso8601String()
                : null,
            'error_code' => $this->error_code,
        ];
    }
}
