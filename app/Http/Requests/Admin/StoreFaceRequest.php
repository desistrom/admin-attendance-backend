<?php

// Tujuan     : Validasi request upload foto wajah user dari dashboard admin
// Caller     : Admin\FaceController::store()
// Dependensi : —
// Main Functions: rules(), authorize()
// Side Effects: —

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreFaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'], // maks 5MB
        ];
    }
}
