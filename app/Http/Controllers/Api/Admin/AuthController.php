<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /** admin sessions last this long, then a fresh sign-in is needed */
    public const TOKEN_DAYS = 14;

    // bcrypt of a random string, used to equalise timing for unknown emails
    private const DUMMY_HASH = '$2y$12$HUEVFy/MHAbKhvZ7ctoq7.KGXan5e4LuZRKrv6PecGwe5z2pkxgr.';

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        // hash even for unknown emails so response time does not reveal accounts
        $valid = Hash::check($data['password'], $user?->password ?? self::DUMMY_HASH);

        if (! $user || ! $valid) {
            return response()->json(['message' => 'Invalid email or password.'], 422);
        }

        $token = Str::random(60);
        $user->forceFill([
            'api_token' => hash('sha256', $token),
            'api_token_expires_at' => now()->addDays(self::TOKEN_DAYS),
        ])->save();

        return response()->json([
            'token' => $token,
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->forceFill(['api_token' => null, 'api_token_expires_at' => null])->save();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
        ]);
    }
}
