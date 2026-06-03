<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\EnrollmentResource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Transaction;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    // ── Daftar kursus yang diambil ─────────────────────────────
    public function index(Request $request)
    {
        $enrollments = Enrollment::with(['course.category', 'course.instructor'])
            ->where('user_id', $request->user()->id)
            ->latest('enrolled_at')
            ->get();

        return response()->json([
            'status' => true,
            'data'   => EnrollmentResource::collection($enrollments),
        ]);
    }

    // ── Enroll kursus gratis ───────────────────────────────────
    public function enroll(Request $request, string $slug)
    {
        $course = Course::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        // Cek sudah enrolled
        $existing = Enrollment::where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->first();

        if ($existing) {
            return response()->json([
                'status'  => false,
                'message' => 'Kamu sudah terdaftar di kursus ini.',
            ], 422);
        }

        // Hanya bisa enroll langsung jika kursus gratis
        if (!$course->is_free) {
            return response()->json([
                'status'  => false,
                'message' => 'Kursus ini berbayar. Silakan lakukan pembayaran terlebih dahulu.',
            ], 422);
        }

        $enrollment = Enrollment::create([
            'user_id'     => $request->user()->id,
            'course_id'   => $course->id,
            'enrolled_at' => now(),
            'progress'    => 0,
        ]);

        // Update total students
        $course->increment('total_students');

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mendaftar kursus!',
            'data'    => new EnrollmentResource($enrollment->load('course.category')),
        ], 201);
    }

    // ── Cek status enrollment ──────────────────────────────────
    public function checkEnrollment(Request $request, string $slug)
    {
        $course = Course::where('slug', $slug)->firstOrFail();

        $enrollment = Enrollment::where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->first();

        return response()->json([
            'status' => true,
            'data'   => [
                'is_enrolled' => (bool) $enrollment,
                'progress'    => $enrollment?->progress ?? 0,
                'enrolled_at' => $enrollment?->enrolled_at?->format('d M Y'),
            ],
        ]);
    }

    // ── Detail enrollment per kursus ───────────────────────────
    public function show(Request $request, string $slug)
    {
        $course = Course::where('slug', $slug)->firstOrFail();

        $enrollment = Enrollment::with(['course.category', 'course.instructor', 'course.lessons'])
            ->where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->firstOrFail();

        // Ambil progress per lesson
        $lessonProgress = \App\Models\LessonProgress::where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->pluck('is_completed', 'lesson_id');

        return response()->json([
            'status' => true,
            'data'   => [
                'enrollment'      => new EnrollmentResource($enrollment),
                'lesson_progress' => $lessonProgress,
            ],
        ]);
    }
}