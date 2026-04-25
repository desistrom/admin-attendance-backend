<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique(User::class, 'code')],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'username' => ['required', 'string', 'alpha_dash', 'max:255', Rule::unique(User::class, 'username')],
            'password' => ['required', 'string', 'min:8'],
            'status' => ['required', 'string', 'in:active,inactive'],
            'user_type' => ['required', 'string', 'in:admin,student,teacher'],
            'is_superadmin' => ['nullable', 'boolean'],
        ];
    }
}
