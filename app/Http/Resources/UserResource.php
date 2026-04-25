<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'username' => $this->username,
            'name' => $this->name,
            'email' => $this->email,
            'status' => $this->status,
            'user_type' => $this->user_type,
            'is_superadmin' => $this->is_superadmin,
            'student' => $this->whenLoaded('student', fn () => [
                'id' => $this->student?->id,
                'name' => $this->student?->name,
                'class' => $this->student?->class,
                'semester' => $this->student?->semester,
                'gender' => $this->student?->gender,
                'major' => $this->student?->major ? [
                    'id' => $this->student->major->id,
                    'name' => $this->student->major->name,
                ] : null,
            ]),
            'teacher' => $this->whenLoaded('teacher', fn () => [
                'id' => $this->teacher?->id,
                'name' => $this->teacher?->name,
                'subject' => $this->teacher?->subject,
                'class' => $this->teacher?->class,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
