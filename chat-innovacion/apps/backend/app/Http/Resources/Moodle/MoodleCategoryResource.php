<?php

namespace App\Http\Resources\Moodle;

use App\Integrations\Moodle\Dto\MoodleCategoryDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MoodleCategoryDto */
class MoodleCategoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'parent' => $this->parent,
            'idnumber' => $this->idnumber,
        ];
    }
}
