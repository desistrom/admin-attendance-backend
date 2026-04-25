<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'schedule_id' => $this->schedule_id,
            'status' => $this->status,
            'check_in_time' => $this->check_in_time?->toIso8601String(),
            'check_out_time' => $this->check_out_time?->toIso8601String(),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'schedule' => $this->whenLoaded('schedule', fn () => new ScheduleResource($this->schedule)),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
