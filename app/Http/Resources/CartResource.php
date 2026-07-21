<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'course_id' => $this->course_id,
            'course'    => [
                'id'             => $this->course->id,
                'title'          => $this->course->title,
                'slug'           => $this->course->slug,
                'color'          => $this->course->color,
                'price'          => $this->course->price,
                'original_price' => $this->course->original_price,
                'is_free'        => $this->course->is_free,
                'level'          => $this->course->level,
                'total_lessons'  => $this->course->lessons()->count(),
                'rating'         => $this->course->rating,
                'category'       => $this->course->category?->name,
                'instructor'     => $this->course->instructor?->name,
            ],
        ];
    }
}