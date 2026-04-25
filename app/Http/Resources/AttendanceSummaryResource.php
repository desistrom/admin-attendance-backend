<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceSummaryResource extends JsonResource
{
    public static ?string $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'start_date' => $this->resource['start_date'],
            'end_date' => $this->resource['end_date'],
            'filters' => [
                'class' => $this->resource['class'],
                'major_id' => $this->resource['major_id'],
                'user_id' => $this->resource['user_id'],
            ],
            'totals' => [
                'attendances' => $this->resource['attendances'],
                'completed' => $this->resource['completed'],
                'pending_check_out' => $this->resource['pending_check_out'],
                'unique_users' => $this->resource['unique_users'],
            ],
        ];
    }
}
