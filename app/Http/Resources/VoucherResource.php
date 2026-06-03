<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VoucherResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'code'         => $this->code,
            'description'  => $this->description,
            'type'         => $this->type,
            'value'        => $this->value,
            'min_purchase' => $this->min_purchase,
            'max_discount' => $this->max_discount,
            'quota'        => $this->quota,
            'used'         => $this->used,
            'remaining'    => $this->quota - $this->used,
            'usage_percent'=> $this->quota > 0
                ? round(($this->used / $this->quota) * 100)
                : 0,
            'is_active'    => $this->is_active,
            'is_valid'     => $this->isValid(),
            'status'       => $this->getStatus(),
            'start_date'   => $this->start_date?->format('d M Y'),
            'end_date'     => $this->end_date?->format('d M Y'),
            'created_at'   => $this->created_at->format('d M Y'),
        ];
    }
}