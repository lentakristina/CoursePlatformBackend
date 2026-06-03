<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Http\Request;

class ProgressController extends Controller
{
    // ── Tandai lesson selesai ──────────────────────────────────
    public function markComplete(Request $request, string $slug, int $lessonId)
    {
        $course = Course::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        // Cek enrollment
        $enrollment = Enrollment::where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->firstOrFail();

        $lesson = Lesson::where('id', $lessonId)
            ->where('course_id', $course->id)
            ->firstOrFail();

        // Simpan progress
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

        // Hitung progress
        $totalLessons     = $course->lessons()->count();
        $completedLessons = LessonProgress::where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->where('is_completed', true)
            ->count();

        $progress = $totalLessons > 0
            ? round(($completedLessons / $totalLessons) * 100)
            : 0;

        $enrollment->update([
            'progress'     => $progress,
            'completed_at' => $progress === 100 ? now() : null,
        ]);

        // Auto-generate sertifikat jika 100%
        $certificateIssued = false;
        if ($progress === 100) {
            $cert = Certificate::firstOrCreate(
                [
                    'user_id'   => $request->user()->id,
                    'course_id' => $course->id,
                ],
                [
                    'credential_id' => 'LH-' . date('Y') . '-'
                        . strtoupper(substr($course->slug, 0, 4)) . '-'
                        . rand(1000, 9999),
                    'issued_at' => now(),
                ]
            );
            $certificateIssued = $cert->wasRecentlyCreated;
        }

        return response()->json([
            'status'  => true,
            'message' => 'Progress berhasil disimpan!',
            'data'    => [
                'progress'           => $progress,
                'completed_lessons'  => $completedLessons,
                'total_lessons'      => $totalLessons,
                'is_completed'       => $progress === 100,
                'certificate_issued' => $certificateIssued,
            ],
        ]);
    }

    // ── Batalkan lesson selesai ────────────────────────────────
    public function markIncomplete(Request $request, string $slug, int $lessonId)
    {
        $course = Course::where('slug', $slug)->firstOrFail();

        $enrollment = Enrollment::where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->firstOrFail();

        LessonProgress::where('user_id', $request->user()->id)
            ->where('lesson_id', $lessonId)
            ->where('course_id', $course->id)
            ->update(['is_completed' => false, 'completed_at' => null]);

        // Recalculate progress
        $totalLessons     = $course->lessons()->count();
        $completedLessons = LessonProgress::where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->where('is_completed', true)
            ->count();

        $progress = $totalLessons > 0
            ? round(($completedLessons / $totalLessons) * 100)
            : 0;

        $enrollment->update([
            'progress'     => $progress,
            'completed_at' => null,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Progress diperbarui.',
            'data'    => [
                'progress'          => $progress,
                'completed_lessons' => $completedLessons,
                'total_lessons'     => $totalLessons,
            ],
        ]);
    }

    // ── Get progress keseluruhan siswa ─────────────────────────
    public function overview(Request $request)
    {
        $userId = $request->user()->id;

        $enrollments = Enrollment::where('user_id', $userId)
            ->with('course')
            ->get();

        $totalCourses    = $enrollments->count();
        $completedCourses= $enrollments->where('progress', 100)->count();
        $totalLessons    = LessonProgress::where('user_id', $userId)->count();
        $completedLessons= LessonProgress::where('user_id', $userId)
            ->where('is_completed', true)->count();
        $certificates    = Certificate::where('user_id', $userId)->count();

        $avgProgress = $totalCourses > 0
            ? round($enrollments->avg('progress'))
            : 0;

        return response()->json([
            'status' => true,
            'data'   => [
                'total_courses'     => $totalCourses,
                'completed_courses' => $completedCourses,
                'in_progress'       => $totalCourses - $completedCourses,
                'total_lessons'     => $totalLessons,
                'completed_lessons' => $completedLessons,
                'certificates'      => $certificates,
                'avg_progress'      => $avgProgress,
            ],
        ]);
    }

    // ── Get progress per kursus ────────────────────────────────
    public function courseProgress(Request $request, string $slug)
    {
        $course = Course::where('slug', $slug)->firstOrFail();

        $enrollment = Enrollment::where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->firstOrFail();

        $lessonProgress = LessonProgress::where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->get()
            ->keyBy('lesson_id')
            ->map(fn($lp) => [
                'is_completed' => $lp->is_completed,
                'completed_at' => $lp->completed_at?->format('d M Y H:i'),
            ]);

        return response()->json([
            'status' => true,
            'data'   => [
                'progress'          => $enrollment->progress,
                'enrolled_at'       => $enrollment->enrolled_at?->format('d M Y'),
                'completed_at'      => $enrollment->completed_at?->format('d M Y'),
                'lesson_progress'   => $lessonProgress,
            ],
        ]);
    }
}