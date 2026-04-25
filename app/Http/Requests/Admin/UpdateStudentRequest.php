<?php

namespace App\Http\Requests\Admin;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        /** @var Student $student */
        $student = $this->route('student');

        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists(User::class, 'id')->where('user_type', 'student'),
                Rule::unique(Student::class, 'user_id')->ignore($student->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'class' => ['required', 'string', 'max:50'],
            'semester' => ['required', 'integer', 'min:1', 'max:14'],
            'gender' => ['required', 'string', 'in:male,female'],
            'major_id' => ['required', 'integer', 'exists:majors,id'],
        ];
    }
}
