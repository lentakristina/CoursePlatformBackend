<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'transaction_id', 'invoice', 'user_id', 'course_id', 'voucher_id',
        'amount', 'original_amount', 'discount', 'gateway_fee', 'net_amount',
        'payment_method', 'status', 'midtrans_order_id', 'midtrans_token',
        'notes', 'paid_at', 'expired_at',
    ];

    protected $casts = [
        'paid_at'    => 'datetime',
        'expired_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function enrollment()
    {
        return $this->hasOne(Enrollment::class);
    }

    // ── Helpers ──
    public function isSuccess(): bool
    {
        return $this->status === 'success';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}