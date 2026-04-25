<?php

namespace App\Http\Requests\Admin;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        /** @var Teacher $teacher */
        $teacher = $this->route('teacher');

        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists(User::class, 'id')->where('user_type', 'teacher'),
                Rule::unique(Teacher::class, 'user_id')->ignore($teacher->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'class' => ['nullable', 'string', 'max:50'],
        ];
    }
}
