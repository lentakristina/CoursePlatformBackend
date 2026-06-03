<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Services\MidtransService;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(private MidtransService $midtrans) {}

    // ── List semua transaksi ───────────────────────────────────
    public function index(Request $request)
    {
        $query = Transaction::with(['user', 'course.category', 'voucher'])
            ->orderByDesc('created_at');

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->search) {
            $q = $request->search;
            $query->where(function ($query) use ($q) {
                $query->where('transaction_id', 'like', "%{$q}%")
                      ->orWhere('invoice', 'like', "%{$q}%")
                      ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$q}%")
                          ->orWhere('email', 'like', "%{$q}%"));
            });
        }

        $transactions = $query->paginate($request->per_page ?? 15);

        return TransactionResource::collection($transactions);
    }

    // ── Detail transaksi ───────────────────────────────────────
    public function show(string $transactionId)
    {
        $transaction = Transaction::with(['user', 'course.category', 'voucher'])
            ->where('transaction_id', $transactionId)
            ->firstOrFail();

        return response()->json([
            'status' => true,
            'data'   => new TransactionResource($transaction),
        ]);
    }

    // ── Verifikasi manual ──────────────────────────────────────
    public function verify(string $transactionId)
    {
        $transaction = Transaction::where('transaction_id', $transactionId)
            ->where('status', 'pending')
            ->firstOrFail();

        $gatewayFee = round($transaction->amount * 0.02);

        $transaction->update([
            'status'      => 'success',
            'paid_at'     => now(),
            'gateway_fee' => $gatewayFee,
            'net_amount'  => $transaction->amount - $gatewayFee,
            'notes'       => 'Diverifikasi manual oleh admin',
        ]);

        // Buat enrollment
        \App\Models\Enrollment::firstOrCreate(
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

        $transaction->course->increment('total_students');

        return response()->json([
            'status'  => true,
            'message' => 'Transaksi berhasil diverifikasi!',
            'data'    => new TransactionResource($transaction->load(['user', 'course.category'])),
        ]);
    }

    // ── Refund ─────────────────────────────────────────────────
    public function refund(Request $request, string $transactionId)
    {
        $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $transaction = Transaction::where('transaction_id', $transactionId)
            ->where('status', 'success')
            ->firstOrFail();

        $transaction->update([
            'status' => 'refunded',
            'notes'  => $request->reason ?? 'Refund diproses oleh admin',
        ]);

        // Hapus enrollment
        \App\Models\Enrollment::where('user_id', $transaction->user_id)
            ->where('course_id', $transaction->course_id)
            ->delete();

        // Kurangi total students
        $transaction->course->decrement('total_students');

        return response()->json([
            'status'  => true,
            'message' => 'Refund berhasil diproses.',
            'data'    => new TransactionResource($transaction->load(['user', 'course.category'])),
        ]);
    }

    // ── Analytics transaksi ────────────────────────────────────
    public function analytics(Request $request)
    {
        $period = $request->period ?? '30d';

        $date = match ($period) {
            '7d'  => now()->subDays(7),
            '30d' => now()->subDays(30),
            '3m'  => now()->subMonths(3),
            '1y'  => now()->subYear(),
            default => now()->subDays(30),
        };

        $transactions = Transaction::where('created_at', '>=', $date);

        $totalGross    = (clone $transactions)->where('status', 'success')->sum('amount');
        $totalNet      = (clone $transactions)->where('status', 'success')->sum('net_amount');
        $totalPending  = (clone $transactions)->where('status', 'pending')->count();
        $totalSuccess  = (clone $transactions)->where('status', 'success')->count();
        $totalFailed   = (clone $transactions)->whereIn('status', ['failed', 'expired'])->count();
        $totalRefunded = (clone $transactions)->where('status', 'refunded')->count();

        // Revenue per hari
        $dailyRevenue = Transaction::where('status', 'success')
            ->where('created_at', '>=', $date)
            ->selectRaw('DATE(created_at) as date, SUM(amount) as revenue, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return response()->json([
            'status' => true,
            'data'   => [
                'summary' => [
                    'gross_revenue'   => $totalGross,
                    'net_revenue'     => $totalNet,
                    'gateway_fee'     => $totalGross - $totalNet,
                    'total_success'   => $totalSuccess,
                    'total_pending'   => $totalPending,
                    'total_failed'    => $totalFailed,
                    'total_refunded'  => $totalRefunded,
                    'aov'             => $totalSuccess > 0 ? round($totalGross / $totalSuccess) : 0,
                ],
                'daily_revenue' => $dailyRevenue,
            ],
        ]);
    }

    // ── Export CSV ─────────────────────────────────────────────
    public function export(Request $request)
    {
        $transactions = Transaction::with(['user', 'course', 'voucher'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderByDesc('created_at')
            ->get();

        $csv = "ID Transaksi,Invoice,Nama,Email,Kursus,Metode,Jumlah,Status,Tanggal\n";

        foreach ($transactions as $tx) {
            $csv .= implode(',', [
                $tx->transaction_id,
                $tx->invoice,
                $tx->user->name,
                $tx->user->email,
                '"' . $tx->course->title . '"',
                $tx->payment_method ?? '-',
                $tx->amount,
                $tx->status,
                $tx->created_at->format('d/m/Y H:i'),
            ]) . "\n";
        }

        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="transactions.csv"',
        ]);
    }
}