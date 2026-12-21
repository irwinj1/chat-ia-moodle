<?php

namespace App\Http\Resources\Moodle;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\MntMoodleConexion */
class MoodleConnectionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'instance_key' => $this->instance_key,
            'moodle_user_id' => $this->moodle_user_id,
            'username' => $this->username,
            'fullname' => $this->fullname,
            'status' => $this->status,
            'last_validated_at' => $this->last_validated_at,
        ];
    }
}
