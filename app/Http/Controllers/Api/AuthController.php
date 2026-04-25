<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()
            ->where('username', $request->string('login')->value())
            ->orWhere('code', $request->string('login')->value())
            ->first();

        if (! $user || ! Hash::check($request->string('password')->value(), $user->password) || $user->status !== 'active') {
            throw ValidationException::withMessages([
                'login' => ['The provided credentials are incorrect or the account is inactive.'],
            ]);
        }

        $token = $user->createToken($request->string('device_name')->value() ?: 'mobile-app');

        return response()->json([
            'message' => 'Login successful.',
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'user' => UserResource::make($user->load(['student.major', 'teacher']))->resolve(),
        ]);
    }

    public function logout(): JsonResponse
    {
        request()->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logout successful.',
        ]);
    }
}
