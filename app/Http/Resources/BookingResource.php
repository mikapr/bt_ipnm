<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'booking_id' => $this->resource['booking_id'],
            'token' => $this->resource['token'],
            'message' => $this->resource['message'],
        ];
    }
}
