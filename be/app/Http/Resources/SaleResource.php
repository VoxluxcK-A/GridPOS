<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'kode'       => $this->invoice_code,
            'total'      => $this->total,
            'dibayar'    => $this->paid,
            'kembalian'  => $this->change_amount,
            'catatan'    => $this->note,
            'kasir'      => $this->user?->name,
            'items'      => $this->when(
                $this->relationLoaded('items'),
                fn () => SaleItemResource::collection($this->items)->resolve($request)
            ),
            'created_at' => $this->created_at,
        ];
    }
}
