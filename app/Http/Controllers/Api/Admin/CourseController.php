<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CourseController extends Controller
{
    // ── List semua kursus ──────────────────────────────────────
    public function index(Request $request)
    {
        $query = Course::with(['category', 'instructor']);

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->search) {
            $query->where('title', 'like', "%{$request->search}%");
        }

        if ($request->category) {
            $query->whereHas('category', fn($q) =>
                $q->where('slug', $request->category)
            );
        }

        $courses = $query->orderByDesc('created_at')
            ->paginate($request->per_page ?? 15);

        return CourseResource::collection($courses);
    }

    // ── Buat kursus baru ───────────────────────────────────────
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'          => 'required|string|min:10|max:200',
            'description'    => 'required|string|min:50',
            'category_id'    => 'required|exists:categories,id',
            'level'          => 'required|in:Pemula,Menengah,Lanjutan,Semua Level',
            'language'       => 'required|string',
            'is_free'        => 'boolean',
            'price'          => 'required_if:is_free,false|integer|min:0',
            'original_price' => 'nullable|integer|min:0',
            'status'         => 'in:draft,published',
            'what_you_learn' => 'nullable|array',
            'requirements'   => 'nullable|array',
            'tags'           => 'nullable|array',
            'color'          => 'nullable|string',
        ]);

        $course = Course::create([
            ...$validated,
            'user_id' => $request->user()->id,
            'slug'    => Str::slug($validated['title']) . '-' . Str::random(6),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Kursus berhasil dibuat!',
            'data'    => new CourseResource($course->load(['category', 'instructor'])),
        ], 201);
    }

    // ── Detail kursus ──────────────────────────────────────────
    public function show(int $id)
    {
        $course = Course::with(['category', 'instructor', 'lessons'])
            ->findOrFail($id);

        return response()->json([
            'status' => true,
            'data'   => new CourseResource($course),
        ]);
    }

    // ── Update kursus ──────────────────────────────────────────
    public function update(Request $request, int $id)
    {
        $course = Course::findOrFail($id);

        $validated = $request->validate([
            'title'          => 'sometimes|string|min:10|max:200',
            'description'    => 'sometimes|string|min:50',
            'category_id'    => 'sometimes|exists:categories,id',
            'level'          => 'sometimes|in:Pemula,Menengah,Lanjutan,Semua Level',
            'language'       => 'sometimes|string',
            'is_free'        => 'boolean',
            'price'          => 'sometimes|integer|min:0',
            'original_price' => 'nullable|integer|min:0',
            'status'         => 'sometimes|in:draft,published,archived',
            'what_you_learn' => 'nullable|array',
            'requirements'   => 'nullable|array',
            'tags'           => 'nullable|array',
            'color'          => 'nullable|string',
        ]);

        // Update slug jika title berubah
        if (isset($validated['title'])) {
            $validated['slug'] = Str::slug($validated['title']) . '-' . Str::random(6);
        }

        $course->update($validated);

        return response()->json([
            'status'  => true,
            'message' => 'Kursus berhasil diupdate!',
            'data'    => new CourseResource($course->load(['category', 'instructor'])),
        ]);
    }

    // ── Hapus kursus ───────────────────────────────────────────
    public function destroy(int $id)
    {
        $course = Course::findOrFail($id);
        $course->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Kursus berhasil dihapus.',
        ]);
    }

    // ── Toggle status ──────────────────────────────────────────
    public function toggleStatus(int $id)
    {
        $course = Course::findOrFail($id);

        $course->update([
            'status' => $course->status === 'published' ? 'draft' : 'published',
        ]);

        return response()->json([
            'status'  => true,
            'message' => "Kursus dijadikan {$course->status}.",
            'data'    => ['status' => $course->status],
        ]);
    }
}