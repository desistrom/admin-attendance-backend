<?php

// Tujuan     : Model Eloquent untuk tabel user_faces — foto wajah referensi per user
// Caller     : Admin\FaceController, Api\FaceController, FaceVerificationService
// Dependensi : tabel user_faces, model User
// Main Functions: scopePrimary(), user()
// Side Effects: —

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'photo_path', 'is_primary', 'uploaded_by'])]
class UserFace extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Scope: hanya foto yang dijadikan primary. */
    public function scopePrimary(Builder $query): Builder
    {
        return $query->where('is_primary', true);
    }
}
