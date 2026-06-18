<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateRoleRequest;
use App\Http\Requests\Api\V1\UpdateRoleRequest;
use App\Http\Resources\Api\V1\RoleResource;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions')->get();
        return RoleResource::collection($roles);
    }

    public function store(CreateRoleRequest $request)
    {
        $role = Role::create(['name' => $request->code, 'guard_name' => 'web']);
        // Store libelle in a custom field if needed, but Spatie default is name
        
        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        return response()->json(new RoleResource($role->load('permissions')), 201);
    }

    public function update(UpdateRoleRequest $request, $id)
    {
        $role = Role::findOrFail($id);
        
        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }
        
        return new RoleResource($role->load('permissions'));
    }
}
