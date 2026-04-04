<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
