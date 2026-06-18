<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateUserRequest;
use App\Http\Requests\Api\V1\UpdateUserRequest;
use App\Http\Requests\Api\V1\UpdateStatutUserRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('roles')->paginate(15);
        return UserResource::collection($users);
    }

    public function store(CreateUserRequest $request)
    {
        $user = User::create([
            'nom' => $request->nom,
            'prenom' => $request->prenom,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'mfa_active' => $request->mfa_active ?? false,
            'statut' => 'actif',
        ]);

        $role = Role::findOrFail($request->role_id);
        $user->assignRole($role);

        return response()->json(new UserResource($user->load('roles')), 201);
    }

    public function show($id)
    {
        $user = User::with('roles')->findOrFail($id);
        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, $id)
    {
        $user = User::findOrFail($id);
        
        $data = $request->validated();
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }
        
        $user->update($data);

        if ($request->has('role_id')) {
            $role = Role::findOrFail($request->role_id);
            $user->syncRoles([$role]);
        }

        return new UserResource($user->load('roles'));
    }

    public function updateStatut(UpdateStatutUserRequest $request, $id)
    {
        $user = User::findOrFail($id);
        $user->update(['statut' => $request->statut]);

        return new UserResource($user);
    }
}
