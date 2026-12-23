<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount('users')->with('permissions')->orderBy('label')->get();
        $permissionsByCategory = Permission::orderBy('category')->orderBy('label')->get()->groupBy('category');

        return view('admin.roles.index', compact('roles', 'permissionsByCategory'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        DB::transaction(function () use ($data) {
            $role = Role::create([
                'nom' => $data['nom'],
                'label' => $data['label'],
                'permissions_configured' => true,
            ]);
            $role->permissions()->sync($data['permissions'] ?? []);
        });

        return redirect()->route('admin.roles.index')->with('success', 'Rôle créé.');
    }

    public function update(Request $request, Role $role)
    {
        $data = $this->validatedData($request, $role);
        DB::transaction(function () use ($data, $role) {
            $role->update([
                'label' => $data['label'],
                'permissions_configured' => true,
            ]);
            $role->permissions()->sync($data['permissions'] ?? []);
        });

        return redirect()->route('admin.roles.index')->with('success', 'Rôle et permissions mis à jour.');
    }

    public function destroy(Role $role)
    {
        if ($role->nom === 'admin' || $role->users()->exists()) {
            return back()->withErrors([
                'role' => 'Ce rôle ne peut pas être supprimé tant qu’il est protégé ou attribué à un utilisateur.',
            ]);
        }

        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', 'Rôle supprimé.');
    }

    private function validatedData(Request $request, ?Role $role = null): array
    {
        $rules = [
            'label' => ['required', 'string', 'max:100'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ];

        if (!$role) {
            $rules['nom'] = ['required', 'string', 'alpha_dash', 'max:50', 'unique:roles,nom'];
        }

        return $request->validate($rules);
    }
}
