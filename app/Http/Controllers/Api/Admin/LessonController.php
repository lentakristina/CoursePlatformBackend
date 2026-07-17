<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\LessonResource;
use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    public function index(int $courseId)
    {
        $course  = Course::findOrFail($courseId);
        $lessons = $course->lessons()->get();

        return response()->json([
            'status' => true,
            'data'   => LessonResource::collection($lessons),
        ]);
    }

    public function store(Request $request, int $courseId)
    {
        $course = Course::findOrFail($courseId);

        $validated = $request->validate([
            'title'           => 'required|string|max:200',
            'description'     => 'nullable|string',
            'video_url'       => 'nullable|url',
            'duration'        => 'required|integer|min:1',
            'order'           => 'required|integer|min:1',
            'section_title'   => 'nullable|string',
            'section_order'   => 'nullable|integer',
            'is_free_preview' => 'boolean',
        ]);

        $lesson = $course->lessons()->create($validated);

        return response()->json([
            'status'  => true,
            'message' => 'Lesson berhasil ditambahkan!',
            'data'    => new LessonResource($lesson),
        ], 201);
    }

    public function update(Request $request, int $courseId, int $lessonId)
    {
        $lesson = Lesson::where('id', $lessonId)
            ->where('course_id', $courseId)
            ->firstOrFail();

        $validated = $request->validate([
            'title'           => 'sometimes|string|max:200',
            'description'     => 'nullable|string',
            'video_url'       => 'nullable|url',
            'duration'        => 'sometimes|integer|min:1',
            'order'           => 'sometimes|integer|min:1',
            'section_title'   => 'nullable|string',
            'section_order'   => 'nullable|integer',
            'is_free_preview' => 'boolean',
        ]);

        $lesson->update($validated);

        return response()->json([
            'status'  => true,
            'message' => 'Lesson berhasil diupdate!',
            'data'    => new LessonResource($lesson),
        ]);
    }

    public function destroy(int $courseId, int $lessonId)
    {
        $lesson = Lesson::where('id', $lessonId)
            ->where('course_id', $courseId)
            ->firstOrFail();

        $lesson->delete();

        return response()->json([
            '+status'  => true,
            'message' => 'Lesson berhasil dihapus.',
        ]);
    }

    public function reorder(Request $request, int $courseId)
    {
        $request->validate([
            'lessons'         => 'required|array',
            'lessons.*.id'    => 'required|integer',
            'lessons.*.order' => 'required|integer',
        ]);

        foreach ($request->lessons as $item) {
            Lesson::where('id', $item['id'])
                ->where('course_id', $courseId)
                ->update(['order' => $item['order']]);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Urutan lesson berhasil diupdate.',
        ]);
    }
}