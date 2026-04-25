<?php

// Tujuan     : Validasi request upload foto wajah dari mobile (user sendiri)
// Caller     : Api\FaceController::store()
// Dependensi : —
// Main Functions: rules(), authorize()
// Side Effects: —

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreFaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'], // maks 5MB
        ];
    }
}
