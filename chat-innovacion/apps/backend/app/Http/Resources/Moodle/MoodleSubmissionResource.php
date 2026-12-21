<?php

namespace App\Http\Resources\Moodle;

use App\Integrations\Moodle\Dto\MoodleSubmissionDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MoodleSubmissionDto */
class MoodleSubmissionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'submission_id' => $this->submissionId,
            'moodle_user_id' => $this->moodleUserId,
            'attempt_number' => $this->attemptNumber,
            'status' => $this->status,
            'grading_status' => $this->gradingStatus,
            'time_modified' => $this->timeModified,
            'online_text' => $this->onlineText,
            'has_files' => $this->hasFiles,
            'content_truncated' => $this->contentTruncated,
        ];
    }
}
