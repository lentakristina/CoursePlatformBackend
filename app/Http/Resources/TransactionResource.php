<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'transaction_id'  => $this->transaction_id,
            'invoice'         => $this->invoice,
            'course'          => [
                'id'        => $this->course->id,
                'title'     => $this->course->title,
                'slug'      => $this->course->slug,
                'thumbnail' => $this->course->thumbnail,
                'color'     => $this->course->color,
                'category'  => $this->course->category->name ?? null,
            ],
            'user'            => [
                'id'    => $this->user->id,
                'name'  => $this->user->name,
                'email' => $this->user->email,
            ],
            'voucher'         => $this->whenLoaded('voucher', fn() => [
                'code'  => $this->voucher?->code,
                'type'  => $this->voucher?->type,
                'value' => $this->voucher?->value,
            ]),
            'amount'          => $this->amount,
            'original_amount' => $this->original_amount,
            'discount'        => $this->discount,
            'gateway_fee'     => $this->gateway_fee,
            'net_amount'      => $this->net_amount,
            'payment_method'  => $this->payment_method,
            'status'          => $this->status,
            'midtrans_token'  => $this->midtrans_token,
            'notes'           => $this->notes,
            'paid_at'         => $this->paid_at?->format('d M Y, H:i'),
            'expired_at'      => $this->expired_at?->format('d M Y, H:i'),
            'created_at'      => $this->created_at->format('d M Y, H:i'),
        ];
    }
}