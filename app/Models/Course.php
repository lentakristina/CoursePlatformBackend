<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'category_id', 'title', 'slug',
        'description', 'thumbnail', 'color', 'level',
        'language', 'is_free', 'price', 'original_price',
        'status', 'what_you_learn', 'requirements', 'tags',
        'total_students', 'rating', 'rating_count',
    ];

    protected $casts = [
        'is_free'        => 'boolean',
        'what_you_learn' => 'array',
        'requirements'   => 'array',
        'tags'           => 'array',
    ];

    // ── Relationships ──
    public function instructor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class)->orderBy('section_order')->orderBy('order');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function enrolledUsers()
    {
        return $this->belongsToMany(User::class, 'enrollments')
                    ->withPivot('progress', 'enrolled_at', 'completed_at');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function reviews()
    {
        return $this->hasMany(CourseReview::class);
    }

    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }

    // ── Helpers ──
    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function getDiscountPercentAttribute(): int
    {
        if ($this->original_price <= 0) return 0;
        return round((1 - $this->price / $this->original_price) * 100);
    }
}