<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseResource;
use App\Http\Resources\LessonResource;
use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    // ── Katalog kursus (publik) ────────────────────────────────
    public function index(Request $request)
    {
        $query = Course::with(['category', 'instructor'])
            ->where('status', 'published');

        // Filter kategori
        if ($request->category) {
            $query->whereHas('category', fn($q) =>
                $q->where('slug', $request->category)
            );
        }

        // Filter level
        if ($request->level) {
            $query->where('level', $request->level);
        }

        // Filter gratis
        if ($request->is_free !== null) {
            $query->where('is_free', filter_var($request->is_free, FILTER_VALIDATE_BOOLEAN));
        }

        // Search
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', "%{$request->search}%")
                  ->orWhere('description', 'like', "%{$request->search}%");
            });
        }

        // Sort
        switch ($request->sort) {
            case 'rating':     $query->orderByDesc('rating'); break;
            case 'price_asc':  $query->orderBy('price'); break;
            case 'price_desc': $query->orderByDesc('price'); break;
            case 'newest':     $query->orderByDesc('created_at'); break;
            default:           $query->orderByDesc('total_students');
        }

        $courses = $query->paginate($request->per_page ?? 12);

        return CourseResource::collection($courses);
    }

    // ── Detail kursus ──────────────────────────────────────────
    public function show(string $slug)
    {
        $course = Course::with(['category', 'instructor', 'lessons', 'reviews.user'])
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        return response()->json([
            'status' => true,
            'data'   => new CourseResource($course),
        ]);
    }

    // ── Lesson list per kursus ─────────────────────────────────
    public function lessons(string $slug)
    {
        $course = Course::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        $lessons = $course->lessons()->get();

        // Group by section
        $sections = $lessons->groupBy('section_title')->map(function ($items, $title) {
            return [
                'title'    => $title,
                'order'    => $items->first()->section_order,
                'lessons'  => LessonResource::collection($items),
                'duration' => $items->sum('duration'),
            ];
        })->sortBy('order')->values();

        return response()->json([
            'status' => true,
            'data'   => $sections,
        ]);
    }

    // ── My Courses (butuh auth) ────────────────────────────────
    public function myCourses(Request $request)
    {
        $courses = Course::with(['category', 'instructor'])
            ->whereHas('enrollments', fn($q) =>
                $q->where('user_id', $request->user()->id)
            )
            ->get();

        return response()->json([
            'status' => true,
            'data'   => CourseResource::collection($courses),
        ]);
    }
}