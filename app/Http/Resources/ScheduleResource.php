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
            'user_id' => $this->user_id,
            'status' => $this->status,
            'check_in_time' => $this->check_in_time,
            'check_out_time' => $this->check_out_time,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'location' => $this->whenLoaded('location', fn () => [
                'latitude' => $this->location?->latitude,
                'longitude' => $this->location?->longitude,
                'radius' => $this->location?->radius,
            ]),
            'user' => $this->whenLoaded('user', fn () => new UserResource($this->user)),
        ];
    }
}
