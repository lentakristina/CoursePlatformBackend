<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LessonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'course_id'       => $this->course_id,
            'section_title'   => $this->section_title,
            'section_order'   => $this->section_order,
            'title'           => $this->title,
            'description'     => $this->description,
            'video_url'       => $this->when(
                $this->is_free_preview || $this->isEnrolled(),
                $this->video_url
            ),
            'duration'        => $this->duration,
            'order'           => $this->order,
            'is_free_preview' => $this->is_free_preview,
            'attachments'     => $this->when(
                $this->isEnrolled(),
                $this->attachments
            ),
            'is_completed'    => $this->when(
                auth()->check(),
                fn() => $this->progress()
                    ->where('user_id', auth()->id())
                    ->where('is_completed', true)
                    ->exists()
            ),
        ];
    }

    private function isEnrolled(): bool
    {
        if (!auth()->check()) return false;
        return \App\Models\Enrollment::where('user_id', auth()->id())
            ->where('course_id', $this->course_id)
            ->exists();
    }
}