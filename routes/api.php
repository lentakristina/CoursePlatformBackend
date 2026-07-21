<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Student\CourseController as StudentCourseController;
use App\Http\Controllers\Api\Student\LessonController as StudentLessonController;
use App\Http\Controllers\Api\Student\EnrollmentController;
use App\Http\Controllers\Api\Student\ProgressController;
use App\Http\Controllers\Api\Student\TransactionController as StudentTransactionController;
use App\Http\Controllers\Api\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Api\Admin\LessonController as AdminLessonController;
use App\Http\Controllers\Api\Admin\TransactionController as AdminTransactionController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Admin\VoucherController;
use App\Http\Controllers\Api\Admin\AnalyticsController;
use App\Http\Controllers\Api\Student\ProfileController;
use App\Http\Controllers\Api\Student\CartController;


Route::prefix('v1')->group(function () {

    // ── Public ─────────────────────────────────────────────────
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login',    [AuthController::class, 'login']);
    });

    Route::get('courses',                          [StudentCourseController::class, 'index']);
    Route::get('courses/{slug}',                   [StudentCourseController::class, 'show']);
    Route::get('courses/{slug}/lessons',           [StudentCourseController::class, 'lessons']);
    Route::get('courses/{slug}/lessons/{lesson}',  [StudentLessonController::class, 'show']);

    // Webhook Midtrans (public)
    Route::post('webhook/midtrans', [StudentTransactionController::class, 'webhook']);

    // ── Protected (semua role) ──────────────────────────────────
    Route::middleware(['auth:sanctum', 'user.active'])->group(function () {

        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me',      [AuthController::class, 'me']);

        // Enrollment (student & admin bisa cek)
        Route::get('courses/{slug}/enrollment',        [EnrollmentController::class, 'checkEnrollment']);
        Route::get('courses/{slug}/enrollment/detail', [EnrollmentController::class, 'show']);
        Route::post('courses/{slug}/enroll',           [EnrollmentController::class, 'enroll']);

        // Profile (semua role bisa akses)
        Route::prefix('profile')->group(function () {
            Route::get('/',                [ProfileController::class, 'show']);
            Route::put('/',                [ProfileController::class, 'update']);
            Route::post('avatar',          [ProfileController::class, 'updateAvatar']);
            Route::put('change-password',  [ProfileController::class, 'changePassword']);
            Route::delete('/',             [ProfileController::class, 'destroy']);
            Route::get('certificates',     [ProfileController::class, 'certificates']);
        });

        // ── Student only ───────────────────────────────────────
        Route::middleware('is.student')->prefix('student')->group(function () {

            // Courses & Enrollment
            Route::get('courses',      [StudentCourseController::class, 'myCourses']);
            Route::get('enrollments',  [EnrollmentController::class, 'index']);

            // Progress
            Route::get('progress',                                                    [ProgressController::class, 'overview']);
            Route::get('progress/{slug}',                                             [ProgressController::class, 'courseProgress']);
            Route::post('progress/{slug}/lessons/{lessonId}/complete',                [ProgressController::class, 'markComplete']);
            Route::post('progress/{slug}/lessons/{lessonId}/incomplete',              [ProgressController::class, 'markIncomplete']);

            // Transactions
            Route::get('transactions',                  [StudentTransactionController::class, 'index']);
            Route::get('transactions/{transactionId}',  [StudentTransactionController::class, 'show']);
            Route::post('transactions/checkout',        [StudentTransactionController::class, 'checkout']);
            Route::post('transactions/check-voucher',   [StudentTransactionController::class, 'checkVoucher']);

            Route::prefix('cart')->group(function () {
                Route::get('/',       [CartController::class, 'index']);
                Route::post('/',      [CartController::class, 'store']);
                Route::delete('{id}', [CartController::class, 'destroy']);
                Route::delete('/',    [CartController::class, 'clear']);
            });
        });

        // ── Admin only ─────────────────────────────────────────
        Route::middleware('is.admin')->prefix('admin')->group(function () {

            // Courses
            Route::apiResource('courses', AdminCourseController::class);
            Route::patch('courses/{id}/toggle-status', [AdminCourseController::class, 'toggleStatus']);

            // Lessons
            Route::get('courses/{courseId}/lessons',               [AdminLessonController::class, 'index']);
            Route::post('courses/{courseId}/lessons',              [AdminLessonController::class, 'store']);
            Route::put('courses/{courseId}/lessons/{lessonId}',    [AdminLessonController::class, 'update']);
            Route::delete('courses/{courseId}/lessons/{lessonId}', [AdminLessonController::class, 'destroy']);
            Route::post('courses/{courseId}/lessons/reorder',      [AdminLessonController::class, 'reorder']);

            // Transactions
            Route::get('transactions',                              [AdminTransactionController::class, 'index']);
            Route::get('transactions/analytics',                    [AdminTransactionController::class, 'analytics']);
            Route::get('transactions/export',                       [AdminTransactionController::class, 'export']);
            Route::get('transactions/{transactionId}',              [AdminTransactionController::class, 'show']);
            Route::post('transactions/{transactionId}/verify',      [AdminTransactionController::class, 'verify']);
            Route::post('transactions/{transactionId}/refund',      [AdminTransactionController::class, 'refund']);

            // Users
            Route::get('users/stats',            [UserController::class, 'stats']);
            Route::get('users',                  [UserController::class, 'index']);
            Route::get('users/{id}',             [UserController::class, 'show']);
            Route::patch('users/{id}/block',     [UserController::class, 'block']);
            Route::patch('users/{id}/unblock',   [UserController::class, 'unblock']);
            Route::patch('users/{id}/toggle',    [UserController::class, 'toggleBlock']);
            Route::get('users/{id}/progress',    [UserController::class, 'progress']);

            // Vouchers
            Route::get('vouchers',              [VoucherController::class, 'index']);
            Route::get('vouchers/stats',        [VoucherController::class, 'stats']);
            Route::post('vouchers',             [VoucherController::class, 'store']);
            Route::get('vouchers/{id}',         [VoucherController::class, 'show']);
            Route::put('vouchers/{id}',         [VoucherController::class, 'update']);
            Route::delete('vouchers/{id}',      [VoucherController::class, 'destroy']);
            Route::patch('vouchers/{id}/toggle',[VoucherController::class, 'toggle']);

            // Analytics
            Route::prefix('analytics')->group(function () {
            Route::get('overview',              [AnalyticsController::class, 'overview']);
            Route::get('revenue-trend',         [AnalyticsController::class, 'revenueTrend']);
            Route::get('enrollment-trend',      [AnalyticsController::class, 'enrollmentTrend']);
            Route::get('top-courses',           [AnalyticsController::class, 'topCourses']);
            Route::get('category-distribution', [AnalyticsController::class, 'categoryDistribution']);
            Route::get('recent-activity',       [AnalyticsController::class, 'recentActivity']);
            Route::get('payment-methods',       [AnalyticsController::class, 'paymentMethods']);
            });
         });
    });
});