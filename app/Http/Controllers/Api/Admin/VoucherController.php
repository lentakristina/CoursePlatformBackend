<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\VoucherResource;
use App\Models\Voucher;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    // ── List semua voucher ─────────────────────────────────────
    public function index(Request $request)
    {
        $query = Voucher::orderByDesc('created_at');

        // Filter status
        if ($request->status === 'active') {
            $query->where('is_active', true)
                  ->where(fn($q) => $q->whereNull('end_date')->orWhere('end_date', '>', now()))
                  ->whereRaw('used < quota');
        } elseif ($request->status === 'inactive') {
            $query->where('is_active', false);
        } elseif ($request->status === 'expired') {
            $query->where('end_date', '<', now());
        }

        // Search
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('code', 'like', "%{$request->search}%")
                  ->orWhere('description', 'like', "%{$request->search}%");
            });
        }

        $vouchers = $query->paginate($request->per_page ?? 15);

        return VoucherResource::collection($vouchers);
    }

    // ── Detail voucher ─────────────────────────────────────────
    public function show(int $id)
    {
        $voucher = Voucher::findOrFail($id);

        return response()->json([
            'status' => true,
            'data'   => new VoucherResource($voucher),
        ]);
    }

    // ── Buat voucher ───────────────────────────────────────────
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code'         => 'required|string|unique:vouchers,code|regex:/^[A-Z0-9]+$/',
            'description'  => 'nullable|string|max:255',
            'type'         => 'required|in:percent,fixed',
            'value'        => 'required|integer|min:1',
            'min_purchase' => 'nullable|integer|min:0',
            'max_discount' => 'nullable|integer|min:0',
            'quota'        => 'required|integer|min:1',
            'is_active'    => 'boolean',
            'start_date'   => 'nullable|date',
            'end_date'     => 'required|date|after:today',
        ]);

        // Validasi value percent max 100
        if ($validated['type'] === 'percent' && $validated['value'] > 100) {
            return response()->json([
                'status'  => false,
                'message' => 'Nilai persentase tidak boleh lebih dari 100.',
            ], 422);
        }

        $voucher = Voucher::create([
            ...$validated,
            'code'      => strtoupper($validated['code']),
            'used'      => 0,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Voucher berhasil dibuat!',
            'data'    => new VoucherResource($voucher),
        ], 201);
    }

    // ── Update voucher ─────────────────────────────────────────
    public function update(Request $request, int $id)
    {
        $voucher = Voucher::findOrFail($id);

        $validated = $request->validate([
            'code'         => 'sometimes|string|unique:vouchers,code,' . $id . '|regex:/^[A-Z0-9]+$/',
            'description'  => 'nullable|string|max:255',
            'type'         => 'sometimes|in:percent,fixed',
            'value'        => 'sometimes|integer|min:1',
            'min_purchase' => 'nullable|integer|min:0',
            'max_discount' => 'nullable|integer|min:0',
            'quota'        => 'sometimes|integer|min:' . $voucher->used,
            'is_active'    => 'boolean',
            'start_date'   => 'nullable|date',
            'end_date'     => 'nullable|date',
        ]);

        if (isset($validated['code'])) {
            $validated['code'] = strtoupper($validated['code']);
        }

        $voucher->update($validated);

        return response()->json([
            'status'  => true,
            'message' => 'Voucher berhasil diupdate!',
            'data'    => new VoucherResource($voucher),
        ]);
    }

    // ── Hapus voucher ──────────────────────────────────────────
    public function destroy(int $id)
    {
        $voucher = Voucher::findOrFail($id);

        // Jangan hapus kalau sudah ada yang pakai
        if ($voucher->used > 0) {
            return response()->json([
                'status'  => false,
                'message' => 'Voucher tidak bisa dihapus karena sudah pernah digunakan.',
            ], 422);
        }

        $voucher->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Voucher berhasil dihapus.',
        ]);
    }

    // ── Toggle aktif/nonaktif ──────────────────────────────────
    public function toggle(int $id)
    {
        $voucher = Voucher::findOrFail($id);

        $voucher->update(['is_active' => !$voucher->is_active]);

        $status = $voucher->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return response()->json([
            'status'  => true,
            'message' => "Voucher berhasil {$status}.",
            'data'    => new VoucherResource($voucher),
        ]);
    }

    // ── Stats voucher ──────────────────────────────────────────
    public function stats()
    {
        $vouchers = Voucher::all();

        return response()->json([
            'status' => true,
            'data'   => [
                'total'     => $vouchers->count(),
                'active'    => $vouchers->filter(fn($v) => $v->getStatus() === 'active')->count(),
                'inactive'  => $vouchers->where('is_active', false)->count(),
                'expired'   => $vouchers->filter(fn($v) => $v->getStatus() === 'expired')->count(),
                'exhausted' => $vouchers->filter(fn($v) => $v->getStatus() === 'exhausted')->count(),
                'total_used'=> $vouchers->sum('used'),
            ],
        ]);
    }
}