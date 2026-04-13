<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserRoleController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::query()
            ->where('is_deleted', false)
            ->with('roles:id,name,label')
            ->orderBy('id')
            ->get(['id', 'name', 'email', 'is_active']);

        return response()->json([
            'data' => $users,
        ]);
    }

    public function roles(): JsonResponse
    {
        $roles = Role::query()->orderBy('id')->get(['id', 'name', 'label']);

        return response()->json([
            'data' => $roles,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();

        if (! $actor || ! $actor->hasRole('admin')) {
            return response()->json([
                'message' => 'Only admins can add system users.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->where('is_deleted', false),
            ],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'is_active' => $validated['is_active'] ?? true,
            'is_deleted' => false,
        ]);

        $user->roles()->sync([$validated['role_id']]);
        $user->load('roles:id,name,label');

        return response()->json([
            'data' => $user,
        ], 201);
    }

    public function updateUserRole(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
        ]);

        $user->roles()->sync([$validated['role_id']]);
        $user->load('roles:id,name,label');

        return response()->json([
            'data' => $user,
        ]);
    }
}
