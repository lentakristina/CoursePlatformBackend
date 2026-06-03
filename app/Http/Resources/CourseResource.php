<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'slug'             => $this->slug,
            'title'            => $this->title,
            'description'      => $this->description,
            'thumbnail'        => $this->thumbnail,
            'color'            => $this->color,
            'category'         => [
                'id'   => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ],
            'instructor'       => [
                'id'     => $this->instructor->id,
                'name'   => $this->instructor->name,
                'avatar' => $this->instructor->avatar,
            ],
            'level'            => $this->level,
            'language'         => $this->language,
            'is_free'          => $this->is_free,
            'price'            => $this->price,
            'original_price'   => $this->original_price,
            'discount_percent' => $this->discount_percent,
            'status'           => $this->status,
            'total_lessons'    => $this->lessons()->count(),
            'total_duration'   => $this->lessons()->sum('duration'),
            'total_students'   => $this->total_students,
            'rating'           => $this->rating,
            'rating_count'     => $this->rating_count,
            'what_you_learn'   => $this->what_you_learn,
            'requirements'     => $this->requirements,
            'tags'             => $this->tags,
            'is_enrolled'      => $this->when(
                auth()->check(),
                fn() => $this->enrollments()
                    ->where('user_id', auth()->id())
                    ->exists()
            ),
            'progress'         => $this->when(
                auth()->check(),
                fn() => $this->enrollments()
                    ->where('user_id', auth()->id())
                    ->value('progress') ?? 0
            ),
            'created_at'       => $this->created_at->format('d M Y'),
            'updated_at'       => $this->updated_at->format('d M Y'),
        ];
    }
}