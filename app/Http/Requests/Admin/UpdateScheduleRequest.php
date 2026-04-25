<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'check_in_time' => ['required', 'date_format:H:i'],
            'check_out_time' => ['required', 'date_format:H:i'],
            'start_date' => ['required', Rule::date()->format('Y-m-d')],
            'end_date' => ['required', Rule::date()->format('Y-m-d')],
            'status' => ['required', 'string', 'in:active,inactive'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['required', 'integer', 'min:10', 'max:10000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->filled('start_date') && $this->filled('end_date') && $this->date('start_date')?->gt($this->date('end_date'))) {
                    $validator->errors()->add('end_date', 'The end date must be after or equal to the start date.');
                }

                if ($this->string('check_in_time')->value() && $this->string('check_out_time')->value() && $this->string('check_out_time')->value() <= $this->string('check_in_time')->value()) {
                    $validator->errors()->add('check_out_time', 'The check-out time must be after the check-in time.');
                }
            },
        ];
    }
}
