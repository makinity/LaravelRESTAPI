<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Issue a Sanctum token for API usage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['sometimes', 'string', 'max:255'],
            'abilities' => ['sometimes', 'array'],
            'abilities.*' => ['in:posts:read,posts:write'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'The provided credentials are incorrect.',
            ], 422);
        }

        $abilities = $validated['abilities'] ?? ['posts:read', 'posts:write'];

        $token = $user->createToken(
            $validated['device_name'] ?? 'api-client',
            $abilities
        );

        return response()->json([
            'token' => $token->plainTextToken,
            'abilities' => $abilities,
            'token_type' => 'Bearer',
        ], 201);
    }
}
