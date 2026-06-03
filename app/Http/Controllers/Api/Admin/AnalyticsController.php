<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    // ── Dashboard overview ─────────────────────────────────────
    public function overview(Request $request)
    {
        $period = $request->period ?? '30d';
        $date   = $this->getPeriodDate($period);

        // Revenue
        $grossRevenue = Transaction::where('status', 'success')
            ->where('created_at', '>=', $date)
            ->sum('amount');

        $netRevenue = Transaction::where('status', 'success')
            ->where('created_at', '>=', $date)
            ->sum('net_amount');

        // Transactions
        $totalTransactions = Transaction::where('created_at', '>=', $date)->count();
        $successTx         = Transaction::where('status', 'success')->where('created_at', '>=', $date)->count();
        $pendingTx         = Transaction::where('status', 'pending')->where('created_at', '>=', $date)->count();
        $failedTx          = Transaction::whereIn('status', ['failed', 'expired'])->where('created_at', '>=', $date)->count();

        // Users
        $totalUsers    = User::where('role', 'student')->count();
        $newUsers      = User::where('role', 'student')->where('created_at', '>=', $date)->count();
        $activeUsers   = User::where('role', 'student')->where('status', 'active')->count();
        $blockedUsers  = User::where('role', 'student')->where('status', 'blocked')->count();

        // Courses
        $totalCourses     = Course::count();
        $publishedCourses = Course::where('status', 'published')->count();
        $draftCourses     = Course::where('status', 'draft')->count();

        // Enrollments
        $totalEnrollments = Enrollment::where('created_at', '>=', $date)->count();
        $completedCourses = Enrollment::where('progress', 100)->where('created_at', '>=', $date)->count();

        // AOV & Conversion
        $aov            = $successTx > 0 ? round($grossRevenue / $successTx) : 0;
        $conversionRate = $totalTransactions > 0
            ? round(($successTx / $totalTransactions) * 100, 1)
            : 0;

        return response()->json([
            'status' => true,
            'data'   => [
                'revenue' => [
                    'gross'          => $grossRevenue,
                    'net'            => $netRevenue,
                    'gateway_fee'    => $grossRevenue - $netRevenue,
                    'aov'            => $aov,
                ],
                'transactions' => [
                    'total'          => $totalTransactions,
                    'success'        => $successTx,
                    'pending'        => $pendingTx,
                    'failed'         => $failedTx,
                    'conversion_rate'=> $conversionRate,
                ],
                'users' => [
                    'total'          => $totalUsers,
                    'new'            => $newUsers,
                    'active'         => $activeUsers,
                    'blocked'        => $blockedUsers,
                ],
                'courses' => [
                    'total'          => $totalCourses,
                    'published'      => $publishedCourses,
                    'draft'          => $draftCourses,
                ],
                'enrollments' => [
                    'total'          => $totalEnrollments,
                    'completed'      => $completedCourses,
                ],
            ],
        ]);
    }

    // ── Revenue trend ──────────────────────────────────────────
    public function revenueTrend(Request $request)
    {
        $period   = $request->period ?? '30d';
        $date     = $this->getPeriodDate($period);
        $groupBy  = $this->getGroupBy($period);

        $revenue = Transaction::where('status', 'success')
            ->where('created_at', '>=', $date)
            ->selectRaw("
                {$groupBy} as period,
                SUM(amount) as gross,
                SUM(net_amount) as net,
                COUNT(*) as count
            ")
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return response()->json([
            'status' => true,
            'data'   => $revenue,
        ]);
    }

    // ── Enrollment trend ───────────────────────────────────────
    public function enrollmentTrend(Request $request)
    {
        $period  = $request->period ?? '30d';
        $date    = $this->getPeriodDate($period);
        $groupBy = $this->getGroupBy($period);

        $enrollments = Enrollment::where('created_at', '>=', $date)
            ->selectRaw("
                {$groupBy} as period,
                COUNT(*) as count
            ")
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return response()->json([
            'status' => true,
            'data'   => $enrollments,
        ]);
    }

    // ── Top courses ────────────────────────────────────────────
    public function topCourses(Request $request)
    {
        $period = $request->period ?? '30d';
        $date   = $this->getPeriodDate($period);
        $limit  = $request->limit ?? 10;

        $courses = Course::withCount([
                'enrollments as enrollment_count' => fn($q) =>
                    $q->where('created_at', '>=', $date),
            ])
            ->with(['category'])
            ->withSum([
                'transactions as revenue' => fn($q) =>
                    $q->where('status', 'success')->where('created_at', '>=', $date),
            ], 'amount')
            ->orderByDesc('enrollment_count')
            ->limit($limit)
            ->get()
            ->map(fn($course) => [
                'id'               => $course->id,
                'title'            => $course->title,
                'slug'             => $course->slug,
                'category'         => $course->category->name ?? null,
                'color'            => $course->color,
                'price'            => $course->price,
                'is_free'          => $course->is_free,
                'enrollment_count' => $course->enrollment_count,
                'revenue'          => $course->revenue ?? 0,
                'rating'           => $course->rating,
                'total_students'   => $course->total_students,
            ]);

        return response()->json([
            'status' => true,
            'data'   => $courses,
        ]);
    }

    // ── Category distribution ──────────────────────────────────
    public function categoryDistribution()
    {
        $distribution = DB::table('courses')
            ->join('categories', 'courses.category_id', '=', 'categories.id')
            ->join('enrollments', 'courses.id', '=', 'enrollments.course_id')
            ->select(
                'categories.name',
                'categories.slug',
                DB::raw('COUNT(enrollments.id) as total_enrollments'),
                DB::raw('COUNT(DISTINCT courses.id) as total_courses')
            )
            ->where('courses.status', 'published')
            ->groupBy('categories.id', 'categories.name', 'categories.slug')
            ->orderByDesc('total_enrollments')
            ->get();

        $total = $distribution->sum('total_enrollments');

        $data = $distribution->map(fn($item) => [
            'name'              => $item->name,
            'slug'              => $item->slug,
            'total_enrollments' => $item->total_enrollments,
            'total_courses'     => $item->total_courses,
            'percentage'        => $total > 0
                ? round(($item->total_enrollments / $total) * 100, 1)
                : 0,
        ]);

        return response()->json([
            'status' => true,
            'data'   => $data,
        ]);
    }

    // ── Recent activity ────────────────────────────────────────
    public function recentActivity(Request $request)
    {
        $limit = $request->limit ?? 10;

        // Recent transactions
        $transactions = Transaction::with(['user', 'course'])
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->map(fn($tx) => [
                'type'    => 'transaction',
                'icon'    => $tx->status === 'success' ? '💳' : '⏳',
                'title'   => $tx->user->name . ' membeli kursus',
                'detail'  => $tx->course->title,
                'amount'  => $tx->amount,
                'status'  => $tx->status,
                'time'    => $tx->created_at->diffForHumans(),
            ]);

        // Recent enrollments
        $enrollments = Enrollment::with(['user', 'course'])
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->map(fn($e) => [
                'type'   => 'enrollment',
                'icon'   => '📚',
                'title'  => $e->user->name . ' mendaftar kursus',
                'detail' => $e->course->title,
                'time'   => $e->created_at->diffForHumans(),
            ]);

        // Recent users
        $users = User::where('role', 'student')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->map(fn($u) => [
                'type'   => 'user',
                'icon'   => '👤',
                'title'  => 'Pengguna baru terdaftar',
                'detail' => $u->name . ' (' . $u->email . ')',
                'time'   => $u->created_at->diffForHumans(),
            ]);

        // Merge & sort by time
        $activity = $transactions->concat($enrollments)->concat($users)
            ->sortByDesc('time')
            ->take($limit)
            ->values();

        return response()->json([
            'status' => true,
            'data'   => $activity,
        ]);
    }

    // ── Payment method distribution ────────────────────────────
    public function paymentMethods(Request $request)
    {
        $period = $request->period ?? '30d';
        $date   = $this->getPeriodDate($period);

        $methods = Transaction::where('status', 'success')
            ->where('created_at', '>=', $date)
            ->whereNotNull('payment_method')
            ->selectRaw('payment_method, COUNT(*) as count, SUM(amount) as total')
            ->groupBy('payment_method')
            ->orderByDesc('count')
            ->get();

        return response()->json([
            'status' => true,
            'data'   => $methods,
        ]);
    }

    // ── Helpers ────────────────────────────────────────────────
    private function getPeriodDate(string $period): \Carbon\Carbon
    {
        return match ($period) {
            '7d'  => now()->subDays(7),
            '30d' => now()->subDays(30),
            '3m'  => now()->subMonths(3),
            '6m'  => now()->subMonths(6),
            '1y'  => now()->subYear(),
            default => now()->subDays(30),
        };
    }

    private function getGroupBy(string $period): string
    {
        return match ($period) {
            '7d', '30d' => "DATE(created_at)",
            '3m', '6m'  => "DATE_FORMAT(created_at, '%Y-%m')",
            '1y'        => "DATE_FORMAT(created_at, '%Y-%m')",
            default     => "DATE(created_at)",
        };
    }
}