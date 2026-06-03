<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Transaction;
use App\Models\Voucher;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TransactionController extends Controller
{
    public function __construct(private MidtransService $midtrans) {}

    // ── Riwayat transaksi siswa ────────────────────────────────
    public function index(Request $request)
    {
        $transactions = Transaction::with(['course.category', 'voucher'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(10);

        return TransactionResource::collection($transactions);
    }

    // ── Detail transaksi ───────────────────────────────────────
    public function show(Request $request, string $transactionId)
    {
        $transaction = Transaction::with(['course.category', 'voucher'])
            ->where('user_id', $request->user()->id)
            ->where('transaction_id', $transactionId)
            ->firstOrFail();

        return response()->json([
            'status' => true,
            'data'   => new TransactionResource($transaction),
        ]);
    }

    // ── Checkout / Buat transaksi ──────────────────────────────
    public function checkout(Request $request)
    {
        $request->validate([
            'course_id'    => 'required|exists:courses,id',
            'voucher_code' => 'nullable|string',
        ]);

        $course = Course::where('id', $request->course_id)
            ->where('status', 'published')
            ->firstOrFail();

        // Cek sudah enrolled
        $alreadyEnrolled = Enrollment::where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->exists();

        if ($alreadyEnrolled) {
            return response()->json([
                'status'  => false,
                'message' => 'Kamu sudah terdaftar di kursus ini.',
            ], 422);
        }

        // Cek kursus gratis
        if ($course->is_free) {
            return response()->json([
                'status'  => false,
                'message' => 'Kursus ini gratis. Gunakan endpoint enroll.',
            ], 422);
        }

        // Hitung harga
        $originalAmount = $course->price;
        $discount       = 0;
        $voucher        = null;

        if ($request->voucher_code) {
            $voucher = Voucher::where('code', strtoupper($request->voucher_code))->first();

            if (!$voucher || !$voucher->isValid()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Voucher tidak valid atau sudah kadaluarsa.',
                ], 422);
            }

            if ($originalAmount < $voucher->min_purchase) {
                return response()->json([
                    'status'  => false,
                    'message' => "Minimum pembelian untuk voucher ini adalah Rp " . number_format($voucher->min_purchase, 0, ',', '.'),
                ], 422);
            }

            $discount = $voucher->calculateDiscount($originalAmount);
        }

        $amount = max(0, $originalAmount - $discount);

        // Buat transaction ID & invoice
        $transactionId = 'TRX-' . date('Ymd') . '-' . strtoupper(Str::random(6));
        $invoice       = 'INV-' . date('Ymd') . '-' . strtoupper(Str::random(6));

        // Buat transaksi
        $transaction = Transaction::create([
            'transaction_id'  => $transactionId,
            'invoice'         => $invoice,
            'user_id'         => $request->user()->id,
            'course_id'       => $course->id,
            'voucher_id'      => $voucher?->id,
            'amount'          => $amount,
            'original_amount' => $originalAmount,
            'discount'        => $discount,
            'gateway_fee'     => 0,
            'net_amount'      => 0,
            'status'          => 'pending',
            'expired_at'      => now()->addHour(),
        ]);

        // Jika amount 0 (full discount), langsung success
        if ($amount === 0) {
            $this->processSuccess($transaction);
            return response()->json([
                'status'  => true,
                'message' => 'Pembayaran berhasil! Kamu sudah bisa mengakses kursus.',
                'data'    => new TransactionResource($transaction->fresh(['course.category', 'voucher'])),
            ]);
        }

        // Buat Midtrans snap token
        try {
            $snapToken = $this->midtrans->createSnapToken($transaction);
            $transaction->update(['midtrans_token' => $snapToken]);

            // Update used voucher
            $voucher?->increment('used');

            return response()->json([
                'status'  => true,
                'message' => 'Transaksi berhasil dibuat. Lanjutkan pembayaran.',
                'data'    => [
                    'transaction'  => new TransactionResource($transaction->load(['course.category', 'voucher'])),
                    'snap_token'   => $snapToken,
                    'client_key'   => config('services.midtrans.client_key'),
                ],
            ]);
        } catch (\Exception $e) {
            $transaction->delete();
            return response()->json([
                'status'  => false,
                'message' => 'Gagal membuat transaksi: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ── Cek voucher ────────────────────────────────────────────
    public function checkVoucher(Request $request)
    {
        $request->validate([
            'code'      => 'required|string',
            'course_id' => 'required|exists:courses,id',
        ]);

        $course  = Course::findOrFail($request->course_id);
        $voucher = Voucher::where('code', strtoupper($request->code))->first();

        if (!$voucher || !$voucher->isValid()) {
            return response()->json([
                'status'  => false,
                'message' => 'Voucher tidak valid atau sudah kadaluarsa.',
            ], 422);
        }

        if ($course->price < $voucher->min_purchase) {
            return response()->json([
                'status'  => false,
                'message' => "Minimum pembelian Rp " . number_format($voucher->min_purchase, 0, ',', '.'),
            ], 422);
        }

        $discount   = $voucher->calculateDiscount($course->price);
        $finalPrice = max(0, $course->price - $discount);

        return response()->json([
            'status' => true,
            'data'   => [
                'code'        => $voucher->code,
                'type'        => $voucher->type,
                'value'       => $voucher->value,
                'discount'    => $discount,
                'final_price' => $finalPrice,
                'description' => $voucher->description,
            ],
        ]);
    }

    // ── Midtrans webhook callback ──────────────────────────────
    public function webhook(Request $request)
    {
        try {
            $notification = $this->midtrans->handleNotification();
            $orderId      = $notification['order_id'];
            $status       = $this->midtrans->mapStatus(
                $notification['transaction_status'],
                $notification['fraud_status'] ?? 'accept'
            );

            $transaction = Transaction::where('transaction_id', $orderId)->firstOrFail();

            if ($transaction->status === 'success') {
                return response()->json(['status' => true, 'message' => 'Already processed.']);
            }

            $transaction->update([
                'status'         => $status,
                'payment_method' => $notification['payment_type'] ?? null,
                'paid_at'        => $status === 'success' ? now() : null,
                'gateway_fee'    => $status === 'success' ? round($transaction->amount * 0.02) : 0,
                'net_amount'     => $status === 'success' ? round($transaction->amount * 0.98) : 0,
            ]);

            if ($status === 'success') {
                $this->processSuccess($transaction);
            }

            return response()->json(['status' => true]);

        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ── Helper: proses setelah payment success ─────────────────
    private function processSuccess(Transaction $transaction): void
    {
        // Buat enrollment
        Enrollment::firstOrCreate(
            [
                'user_id'   => $transaction->user_id,
                'course_id' => $transaction->course_id,
            ],
            [
                'transaction_id' => $transaction->id,
                'enrolled_at'    => now(),
                'progress'       => 0,
            ]
        );

        // Update total students
        $transaction->course->increment('total_students');

        // Update status transaksi
        $transaction->update(['status' => 'success', 'paid_at' => now()]);
    }
}