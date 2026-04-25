<?php

namespace App\Http\Requests\Admin;

use App\Models\Major;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMajorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        /** @var Major $major */
        $major = $this->route('major');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique(Major::class, 'name')->ignore($major->id)],
        ];
    }
}
