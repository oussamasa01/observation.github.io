<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $users = User::query()
            ->orderBy('role')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => $this->payload($user, $request->user()));

        return response()->json(['data' => $users]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['sometimes', Rule::in([User::ROLE_TEACHER])],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => User::ROLE_TEACHER,
        ]);

        return response()->json([
            'data' => $this->payload($user, $request->user()),
            'message' => 'Compte enseignant créé avec succès.',
        ], 201);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->isAdmin() || $user->id === $request->user()->id) {
            abort(403, 'Ce compte ne peut pas être supprimé.');
        }

        $name = $user->name;
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => "Le compte de {$name} a été supprimé."]);
    }

    /** @return array<string, mixed> */
    private function payload(User $user, User $current): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'created_at' => $user->created_at,
            'is_current' => $user->id === $current->id,
            'can_delete' => $user->role === User::ROLE_TEACHER && $user->id !== $current->id,
        ];
    }
}
