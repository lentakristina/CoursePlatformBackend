<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartResource;
use App\Models\Cart;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\Request;

class CartController extends Controller
{
    // ── Isi keranjang ────────────────────────────────
    public function index(Request $request)
    {
        $items = Cart::with(['course.category', 'course.instructor'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data'   => CartResource::collection($items),
        ]);
    }

    // ── Tambah course ke keranjang ──────────────────
    public function store(Request $request)
    {
        $request->validate([
            'course_id' => 'required|exists:courses,id',
        ]);

        $course = Course::where('id', $request->course_id)
            ->where('status', 'published')
            ->firstOrFail();

        if ($course->is_free) {
            return response()->json([
                'status'  => false,
                'message' => 'Kursus gratis tidak perlu masuk keranjang, langsung daftar saja.',
            ], 422);
        }

        $alreadyEnrolled = Enrollment::where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->exists();

        if ($alreadyEnrolled) {
            return response()->json([
                'status'  => false,
                'message' => 'Kamu sudah terdaftar di kursus ini.',
            ], 422);
        }

        $cart = Cart::firstOrCreate([
            'user_id'   => $request->user()->id,
            'course_id' => $course->id,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Kursus ditambahkan ke keranjang.',
            'data'    => new CartResource($cart->load('course.category')),
        ], 201);
    }

    // ── Hapus 1 item dari keranjang ──────────────────
    public function destroy(Request $request, int $id)
    {
        $cart = Cart::where('user_id', $request->user()->id)
            ->where('id', $id)
            ->firstOrFail();

        $cart->delete();

        return response()->json(['status' => true, 'message' => 'Kursus dihapus dari keranjang.']);
    }

    // ── Kosongkan keranjang (dipanggil setelah checkout sukses) ──
    public function clear(Request $request)
    {
        Cart::where('user_id', $request->user()->id)->delete();

        return response()->json(['status' => true]);
    }
}