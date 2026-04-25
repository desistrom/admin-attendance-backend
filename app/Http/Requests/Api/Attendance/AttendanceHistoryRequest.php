<?php

namespace App\Http\Requests\Api\Attendance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AttendanceHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'start_date' => ['nullable', Rule::date()->format('Y-m-d')],
            'end_date' => ['nullable', Rule::date()->format('Y-m-d')],
            'status' => ['nullable', 'string', 'in:checked_in,completed'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->filled('start_date') && $this->filled('end_date') && $this->date('start_date')?->gt($this->date('end_date'))) {
                    $validator->errors()->add('end_date', 'The end date must be after or equal to the start date.');
                }
            },
        ];
    }
}
