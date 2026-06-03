<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\LessonResource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    // ── Detail lesson ──────────────────────────────────────────
    public function show(Request $request, string $slug, int $lessonId)
    {
        $course = Course::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        $lesson = Lesson::where('id', $lessonId)
            ->where('course_id', $course->id)
            ->firstOrFail();

        // Cek akses — harus enrolled atau free preview
        if (!$lesson->is_free_preview) {
            $enrolled = Enrollment::where('user_id', $request->user()->id)
                ->where('course_id', $course->id)
                ->exists();

            if (!$enrolled) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Kamu belum terdaftar di kursus ini.',
                ], 403);
            }
        }

        return response()->json([
            'status' => true,
            'data'   => new LessonResource($lesson),
        ]);
    }

    // ── Tandai lesson selesai ──────────────────────────────────
    public function markComplete(Request $request, string $slug, int $lessonId)
    {
        $course = Course::where('slug', $slug)->firstOrFail();

        // Cek enrollment
        $enrollment = Enrollment::where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->firstOrFail();

        $lesson = Lesson::where('id', $lessonId)
            ->where('course_id', $course->id)
            ->firstOrFail();

        // Update atau buat progress
        LessonProgress::updateOrCreate(
            [
                'user_id'   => $request->user()->id,
                'lesson_id' => $lesson->id,
                'course_id' => $course->id,
            ],
            [
                'is_completed' => true,
                'completed_at' => now(),
            ]
        );

        // Update persentase progress enrollment
        $totalLessons     = $course->lessons()->count();
        $completedLessons = LessonProgress::where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->where('is_completed', true)
            ->count();

        $progress = $totalLessons > 0
            ? round(($completedLessons / $totalLessons) * 100)
            : 0;

        $enrollment->update(['progress' => $progress]);

        // Auto-generate sertifikat jika 100%
        if ($progress === 100) {
            \App\Models\Certificate::firstOrCreate(
                [
                    'user_id'   => $request->user()->id,
                    'course_id' => $course->id,
                ],
                [
                    'credential_id' => 'LH-' . date('Y') . '-' . strtoupper(substr($course->slug, 0, 4)) . '-' . rand(1000, 9999),
                    'issued_at'     => now(),
                ]
            );
        }

        return response()->json([
            'status'   => true,
            'message'  => 'Lesson ditandai selesai!',
            'data'     => [
                'progress'          => $progress,
                'completed_lessons' => $completedLessons,
                'total_lessons'     => $totalLessons,
                'certificate_issued'=> $progress === 100,
            ],
        ]);
    }
}