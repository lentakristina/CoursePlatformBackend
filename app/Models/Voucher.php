<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $fillable = [
        'code', 'description', 'type', 'value',
        'min_purchase', 'max_discount', 'quota',
        'used', 'is_active', 'start_date', 'end_date',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'start_date' => 'datetime',
        'end_date'   => 'datetime',
    ];

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    // ── Helpers ──
    public function isValid(): bool
    {
        if (!$this->is_active) return false;
        if ($this->used >= $this->quota) return false;
        if ($this->end_date && now()->isAfter($this->end_date)) return false;
        return true;
    }

    public function calculateDiscount(int $amount): int
    {
        if ($amount < $this->min_purchase) return 0;

        if ($this->type === 'percent') {
            $discount = round($amount * $this->value / 100);
            if ($this->max_discount) {
                $discount = min($discount, $this->max_discount);
            }
            return $discount;
        }

        return min($this->value, $amount);
    }

    public function getStatus(): string
    {
        if ($this->end_date && now()->isAfter($this->end_date)) return 'expired';
        if (!$this->is_active) return 'inactive';
        if ($this->used >= $this->quota) return 'exhausted';
        return 'active';
    }
}