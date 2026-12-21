<?php

namespace App\Http\Resources\Moodle;

use App\Integrations\Moodle\Dto\MoodleAssignmentDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MoodleAssignmentDto */
class MoodleAssignmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'course_id' => $this->courseId,
            'name' => $this->name,
            'intro' => $this->intro,
            'due_date' => $this->dueDate,
            'max_grade' => $this->maxGrade,
        ];
    }
}
