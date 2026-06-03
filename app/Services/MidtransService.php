<?php

namespace App\Services;

use App\Models\Transaction;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Notification;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey    = config('services.midtrans.server_key');
        Config::$isProduction = config('services.midtrans.env') === 'production';
        Config::$isSanitized  = true;
        Config::$is3ds        = true;
    }

    // ── Buat Snap Token ────────────────────────────────────────
    public function createSnapToken(Transaction $transaction): string
    {
        $params = [
            'transaction_details' => [
                'order_id'     => $transaction->transaction_id,
                'gross_amount' => $transaction->amount,
            ],
            'customer_details' => [
                'first_name' => $transaction->user->name,
                'email'      => $transaction->user->email,
            ],
            'item_details' => [
                [
                    'id'       => $transaction->course->id,
                    'price'    => $transaction->amount,
                    'quantity' => 1,
                    'name'     => substr($transaction->course->title, 0, 50),
                ],
            ],
            'expiry' => [
                'duration' => 1,
                'unit'     => 'hours',
            ],
        ];

        return Snap::getSnapToken($params);
    }

    // ── Handle Webhook Notification ────────────────────────────
    public function handleNotification(): array
    {
        $notification = new Notification();

        return [
            'order_id'           => $notification->order_id,
            'transaction_status' => $notification->transaction_status,
            'fraud_status'       => $notification->fraud_status,
            'payment_type'       => $notification->payment_type,
            'gross_amount'       => $notification->gross_amount,
        ];
    }

    // ── Map status Midtrans ke status lokal ────────────────────
    public function mapStatus(string $transactionStatus, string $fraudStatus): string
    {
        if ($transactionStatus === 'capture') {
            return $fraudStatus === 'challenge' ? 'pending' : 'success';
        }

        return match ($transactionStatus) {
            'settlement' => 'success',
            'pending'    => 'pending',
            'deny',
            'cancel',
            'failure'    => 'failed',
            'expire'     => 'expired',
            default      => 'pending',
        };
    }
}