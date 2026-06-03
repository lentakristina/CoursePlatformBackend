<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    // ── Get profile ────────────────────────────────────────────
    public function show(Request $request)
    {
        $user = $request->user()->load([
            'enrollments',
            'transactions',
            'certificates',
        ]);

        return response()->json([
            'status' => true,
            'data'   => [
                'id'       => $user->id,
                'name'     => $user->name,
                'email'    => $user->email,
                'avatar'   => $user->avatar,
                'phone'    => $user->phone,
                'bio'      => $user->bio,
                'location' => $user->location,
                'website'  => $user->website,
                'role'     => $user->role,
                'status'   => $user->status,
                'stats'    => [
                    'courses_enrolled'  => $user->enrollments->count(),
                    'courses_completed' => $user->enrollments->where('progress', 100)->count(),
                    'certificates'      => $user->certificates->count(),
                    'total_spent'       => $user->transactions
                        ->where('status', 'success')
                        ->sum('amount'),
                ],
                'joined_at' => $user->created_at->format('d M Y'),
            ],
        ]);
    }

    // ── Update profile ─────────────────────────────────────────
    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name'     => 'sometimes|string|min:3|max:100',
            'email'    => 'sometimes|email|unique:users,email,' . $user->id,
            'phone'    => 'nullable|string|max:20',
            'bio'      => 'nullable|string|max:200',
            'location' => 'nullable|string|max:100',
            'website'  => 'nullable|url|max:200',
        ]);

        $user->update($validated);

        return response()->json([
            'status'  => true,
            'message' => 'Profil berhasil diperbarui!',
            'data'    => new UserResource($user),
        ]);
    }

    // ── Update avatar ──────────────────────────────────────────
    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $user = $request->user();

        // Upload ke storage
        $path = $request->file('avatar')->store('avatars', 'public');
        $url  = asset('storage/' . $path);

        // Hapus avatar lama
        if ($user->avatar && str_contains($user->avatar, 'storage')) {
            $oldPath = str_replace(asset('storage/'), '', $user->avatar);
            \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath);
        }

        $user->update(['avatar' => $url]);

        return response()->json([
            'status'  => true,
            'message' => 'Avatar berhasil diperbarui!',
            'data'    => ['avatar' => $url],
        ]);
    }

    // ── Change password ────────────────────────────────────────
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password'     => [
                'required',
                'string',
                'confirmed',
                Password::min(8)->letters()->mixedCase()->numbers(),
            ],
        ]);

        $user = $request->user();

        // Cek password lama
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => 'Password saat ini tidak sesuai.',
                'errors'  => ['current_password' => ['Password saat ini tidak sesuai.']],
            ], 422);
        }

        // Pastikan password baru berbeda
        if (Hash::check($request->new_password, $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => 'Password baru tidak boleh sama dengan password lama.',
            ], 422);
        }

        $user->update(['password' => $request->new_password]);

        // Revoke semua token lain kecuali yang sekarang
        $user->tokens()
            ->where('id', '!=', $request->user()->currentAccessToken()->id)
            ->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Password berhasil diubah!',
        ]);
    }

    // ── Delete account ─────────────────────────────────────────
    public function destroy(Request $request)
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        $user = $request->user();

        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => 'Password tidak sesuai.',
            ], 422);
        }

        // Revoke semua token
        $user->tokens()->delete();

        // Soft delete atau update status
        $user->update(['status' => 'blocked']);

        return response()->json([
            'status'  => true,
            'message' => 'Akun berhasil dinonaktifkan.',
        ]);
    }

    // ── Get certificates ───────────────────────────────────────
    public function certificates(Request $request)
    {
        $certificates = $request->user()
            ->certificates()
            ->with('course.category')
            ->get()
            ->map(fn($cert) => [
                'id'            => $cert->id,
                'credential_id' => $cert->credential_id,
                'issued_at'     => $cert->issued_at?->format('d M Y'),
                'course'        => [
                    'id'       => $cert->course->id,
                    'title'    => $cert->course->title,
                    'slug'     => $cert->course->slug,
                    'category' => $cert->course->category->name ?? null,
                    'color'    => $cert->course->color,
                    'instructor' => $cert->course->instructor->name ?? null,
                ],
            ]);

        return response()->json([
            'status' => true,
            'data'   => $certificates,
        ]);
    }
}