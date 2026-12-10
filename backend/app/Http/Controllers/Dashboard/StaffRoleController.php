<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\StaffRole;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class StaffRoleController extends Controller
{
    public function index()
    {
        return Inertia::render('StaffRoles/Index', [
            'roles'       => StaffRole::withCount('users')->orderBy('name')->get(),
            'permissions' => array_keys(StaffRole::PERMISSIONS),
        ]);
    }

    public function store(Request $request)
    {
        StaffRole::create($this->validated($request));

        return back()->with('success', 'Role created.');
    }

    public function update(Request $request, StaffRole $staffRole)
    {
        $staffRole->update($this->validated($request, $staffRole));

        return back()->with('success', 'Role updated.');
    }

    public function destroy(StaffRole $staffRole)
    {
        if ($staffRole->users()->withTrashed()->exists()) {
            return back()->with('error', 'Move the admins who have this role to another role first.');
        }
        $staffRole->delete();

        return back()->with('success', 'Role deleted.');
    }

    private function validated(Request $request, ?StaffRole $role = null): array
    {
        return $request->validate([
            'name'          => ['required', 'string', 'max:100', Rule::unique('staff_roles', 'name')->ignore($role?->id)],
            'description'   => 'nullable|string|max:255',
            'permissions'   => 'required|array|min:1',
            'permissions.*' => ['required', 'string', 'distinct', Rule::in(array_keys(StaffRole::PERMISSIONS))],
        ]);
    }
}
