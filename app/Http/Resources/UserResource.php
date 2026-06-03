<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'name'              => $this->name,
            'email'             => $this->email,
            'avatar'            => $this->avatar,
            'phone'             => $this->phone,
            'bio'               => $this->bio,
            'location'          => $this->location,
            'website'           => $this->website,
            'role'              => $this->role,
            'status'            => $this->status,
            'courses_enrolled'  => $this->whenCounted('enrollments'),
            'courses_completed' => $this->when(
                $this->relationLoaded('enrollments'),
                fn() => $this->enrollments->where('progress', 100)->count()
            ),
            'total_spent'       => $this->when(
                $this->relationLoaded('transactions'),
                fn() => $this->transactions
                    ->where('status', 'success')
                    ->sum('amount')
            ),
            'joined_at'         => $this->created_at->format('d M Y'),
            'last_active'       => $this->updated_at->diffForHumans(),
        ];
    }
}