<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScheduleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'admin_id' => $this->admin_id,
            'mode' => $this->mode,
            'capacity' => $this->capacity,
            'working_hours' => $this->working_hours,
            'public_url' => url('/b/'.$this->admin->slug),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
