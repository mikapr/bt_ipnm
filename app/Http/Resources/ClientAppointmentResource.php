<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientAppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'status' => $this->resource['status'],
            'starts_at' => $this->resource['starts_at'],
            'ends_at' => $this->resource['ends_at'],
            'business_name' => $this->resource['business_name'],
            'admin_name' => $this->resource['admin_name'],
        ];
    }
}
