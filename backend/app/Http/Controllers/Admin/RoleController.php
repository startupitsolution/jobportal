<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount('users')->with('permissions')->orderBy('name')->get();
        $permissions = Permission::orderBy('group')->orderBy('name')->get()->groupBy('group');
        return view('admin.roles.index', compact('roles', 'permissions'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:50|unique:roles,name',
            'display_name' => 'required|string|max:100',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $role = Role::create([
            'name' => Str::slug($data['name']),
            'display_name' => $data['display_name'],
        ]);
        $role->permissions()->sync($data['permissions'] ?? []);

        return back()->with('success', 'Role created.');
    }

    public function update(Request $request, Role $role)
    {
        $data = $request->validate(['display_name' => 'required|string|max:100']);
        abort_if($role->is_system, 422, 'System roles cannot be renamed.');
        $role->update($data);
        return back()->with('success', 'Role updated.');
    }

    public function syncPermissions(Request $request, Role $role)
    {
        $request->validate(['permissions' => 'array', 'permissions.*' => 'exists:permissions,id']);
        abort_if($role->name === 'super-admin', 422, 'Super-admin keeps all permissions.');
        $role->permissions()->sync($request->input('permissions', []));
        return back()->with('success', 'Permissions synced.');
    }

    public function destroy(Role $role)
    {
        abort_if($role->is_system, 422, 'System roles cannot be deleted.');
        abort_if($role->users()->exists(), 422, 'Role is assigned to users.');
        $role->delete();
        return back()->with('success', 'Role deleted.');
    }

    public function auditLogs(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->filled('q'), fn ($q) => $q->where('action', 'like', '%' . $request->q . '%'))
            ->latest()->paginate(25);
        return view('admin.roles.audit-logs', compact('logs'));
    }

    public function activityLogs(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->latest()->paginate(25);
        return view('admin.roles.activity-logs', compact('logs'));
    }
}
