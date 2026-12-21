<?php

namespace App\Http\Resources\Moodle;

use App\Integrations\Moodle\Dto\MoodleCourseDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MoodleCourseDto */
class MoodleCourseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shortname' => $this->shortname,
            'fullname' => $this->fullname,
            'visible' => $this->visible,
            'startdate' => $this->startdate,
            'enddate' => $this->enddate,
        ];
    }
}
