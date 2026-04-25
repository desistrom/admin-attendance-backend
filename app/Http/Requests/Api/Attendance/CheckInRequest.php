<?php

// Tujuan     : Validasi request check-in presensi dari mobile (lokasi + foto wajah opsional)
// Caller     : Api\AttendanceController::checkIn()
// Dependensi : —
// Main Functions: rules(), authorize()
// Side Effects: —

namespace App\Http\Requests\Api\Attendance;

use Illuminate\Foundation\Http\FormRequest;

class CheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'schedule_id' => ['required', 'integer', 'exists:schedules,id'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'face_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'], // opsional, maks 5MB
        ];
    }
}
