<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'course'            => new CourseResource($this->whenLoaded('course')),
            'progress'          => $this->progress,
            'enrolled_at'       => $this->enrolled_at?->format('d M Y'),
            'completed_at'      => $this->completed_at?->format('d M Y'),
            'last_lesson'       => $this->whenLoaded('course', function () use ($request) {
                return \App\Models\LessonProgress::where('user_id', $request->user()?->id)
                    ->where('course_id', $this->course_id)
                    ->where('is_completed', true)
                    ->latest('completed_at')
                    ->with('lesson')
                    ->first()?->lesson?->title;
            }),
            'completed_lessons' => \App\Models\LessonProgress::where('user_id', $request->user()?->id)
                ->where('course_id', $this->course_id)
                ->where('is_completed', true)
                ->count(),
            'total_lessons'     => $this->whenLoaded('course', fn() => $this->course->lessons()->count()),
            'certificate'       => $this->whenLoaded('course', function () use ($request) {
                return \App\Models\Certificate::where('user_id', $request->user()?->id)
                    ->where('course_id', $this->course_id)
                    ->first()?->only(['credential_id', 'issued_at']);
            }),
        ];
    }
}