<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Admin accounts. Every user in the users table can sign in to the
 * admin console, so this is the list of people with admin access.
 */
class UserAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $users = User::orderBy('name')->get(['id', 'name', 'email', 'created_at', 'api_token'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'created_at' => $u->created_at,
                'signed_in' => $u->api_token !== null,
                'is_you' => $u->id === $request->user()->id,
            ]);

        return response()->json($users);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create($data);

        return response()->json(['id' => $user->id, 'name' => $user->name, 'email' => $user->email], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];

        if (! empty($data['password'])) {
            $user->password = $data['password'];
            // someone else's password was reset: end their session
            if ($user->id !== $request->user()->id) {
                $user->api_token = null;
            }
        }

        $user->save();

        return response()->json(['id' => $user->id, 'name' => $user->name, 'email' => $user->email]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 422);
        }

        if (User::count() <= 1) {
            return response()->json(['message' => 'At least one admin account must remain.'], 422);
        }

        $user->delete();

        return response()->json(['message' => 'Deleted.']);
    }
}
