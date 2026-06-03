<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    // ── List semua user ────────────────────────────────────────
    public function index(Request $request)
    {
        $query = User::withCount('enrollments')
            ->with(['transactions'])
            ->orderByDesc('created_at');

        // Filter status
        if ($request->status) {
            $query->where('status', $request->status);
        }

        // Filter role
        if ($request->role) {
            $query->where('role', $request->role);
        }

        // Search
        if ($request->search) {
            $q = $request->search;
            $query->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                      ->orWhere('email', 'like', "%{$q}%")
                      ->orWhere('location', 'like', "%{$q}%");
            });
        }

        $users = $query->paginate($request->per_page ?? 15);

        return UserResource::collection($users);
    }

    // ── Detail user ────────────────────────────────────────────
    public function show(int $id)
    {
        $user = User::withCount('enrollments')
            ->with(['enrollments.course', 'transactions', 'certificates'])
            ->findOrFail($id);

        return response()->json([
            'status' => true,
            'data'   => new UserResource($user),
        ]);
    }

    // ── Block user ─────────────────────────────────────────────
    public function block(int $id)
    {
        $user = User::findOrFail($id);

        if ($user->isAdmin()) {
            return response()->json([
                'status'  => false,
                'message' => 'Tidak bisa memblokir akun admin.',
            ], 403);
        }

        $user->update(['status' => 'blocked']);

        // Revoke semua token
        $user->tokens()->delete();

        return response()->json([
            'status'  => true,
            'message' => "User {$user->name} berhasil diblokir.",
            'data'    => new UserResource($user),
        ]);
    }

    // ── Unblock user ───────────────────────────────────────────
    public function unblock(int $id)
    {
        $user = User::findOrFail($id);

        $user->update(['status' => 'active']);

        return response()->json([
            'status'  => true,
            'message' => "User {$user->name} berhasil diaktifkan kembali.",
            'data'    => new UserResource($user),
        ]);
    }

    // ── Toggle block/unblock ───────────────────────────────────
    public function toggleBlock(int $id)
    {
        $user = User::findOrFail($id);

        if ($user->isAdmin()) {
            return response()->json([
                'status'  => false,
                'message' => 'Tidak bisa mengubah status akun admin.',
            ], 403);
        }

        $newStatus = $user->status === 'active' ? 'blocked' : 'active';
        $user->update(['status' => $newStatus]);

        if ($newStatus === 'blocked') {
            $user->tokens()->delete();
        }

        return response()->json([
            'status'  => true,
            'message' => "Status user berhasil diubah menjadi {$newStatus}.",
            'data'    => new UserResource($user),
        ]);
    }

    // ── Progress belajar per user ──────────────────────────────
    public function progress(int $id)
    {
        $user = User::findOrFail($id);

        $enrollments = $user->enrollments()
            ->with(['course.category'])
            ->get();

        $data = $enrollments->map(fn($enrollment) => [
            'course'            => [
                'id'       => $enrollment->course->id,
                'title'    => $enrollment->course->title,
                'category' => $enrollment->course->category->name ?? null,
                'color'    => $enrollment->course->color,
            ],
            'progress'          => $enrollment->progress,
            'enrolled_at'       => $enrollment->enrolled_at?->format('d M Y'),
            'completed_at'      => $enrollment->completed_at?->format('d M Y'),
            'completed_lessons' => \App\Models\LessonProgress::where('user_id', $user->id)
                ->where('course_id', $enrollment->course_id)
                ->where('is_completed', true)
                ->count(),
            'total_lessons'     => $enrollment->course->lessons()->count(),
        ]);

        return response()->json([
            'status' => true,
            'data'   => [
                'user'        => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                ],
                'enrollments' => $data,
                'summary'     => [
                    'total_courses'     => $enrollments->count(),
                    'completed_courses' => $enrollments->where('progress', 100)->count(),
                    'avg_progress'      => $enrollments->count() > 0
                        ? round($enrollments->avg('progress'))
                        : 0,
                ],
            ],
        ]);
    }

    // ── Summary stats ──────────────────────────────────────────
    public function stats()
    {
        return response()->json([
            'status' => true,
            'data'   => [
                'total'    => User::count(),
                'students' => User::where('role', 'student')->count(),
                'admins'   => User::where('role', 'admin')->count(),
                'active'   => User::where('status', 'active')->count(),
                'blocked'  => User::where('status', 'blocked')->count(),
                'new_this_month' => User::whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->count(),
            ],
        ]);
    }
}