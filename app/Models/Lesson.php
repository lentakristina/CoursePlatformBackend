<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    protected $fillable = [
        'course_id', 'section_title', 'section_order',
        'title', 'description', 'video_url',
        'duration', 'order', 'is_free_preview', 'attachments',
    ];

    protected $casts = [
        'is_free_preview' => 'boolean',
        'attachments'     => 'array',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function progress()
    {
        return $this->hasMany(LessonProgress::class);
    }
}