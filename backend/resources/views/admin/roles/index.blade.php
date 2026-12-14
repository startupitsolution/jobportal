@extends('layouts.dashboard')
@section('title', 'Roles & Permissions')
@section('page_title', 'Roles & Permissions')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Roles & Permissions</li>
@endsection

@section('content')
<div class="row g-4">
    {{-- Roles table + create --}}
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0">Create Role</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.roles.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" maxlength="50" value="{{ old('name') }}" required placeholder="e.g. moderator">
                        <div class="form-text">Lowercase identifier — will be slugged automatically.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Display Name <span class="text-danger">*</span></label>
                        <input type="text" name="display_name" class="form-control" maxlength="100" value="{{ old('display_name') }}" required placeholder="e.g. Moderator">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Permissions</label>
                        <div style="max-height:220px;overflow-y:auto;border:1px solid var(--border);border-radius:8px;padding:.75rem">
                            @foreach($permissions as $group => $perms)
                            <div class="mb-2">
                                <div class="text-muted xsmall text-uppercase fw-bold mb-1">{{ $group }}</div>
                                @foreach($perms as $p)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $p->id }}" id="newperm-{{ $p->id }}">
                                    <label class="form-check-label small" for="newperm-{{ $p->id }}">{{ $p->display_name }}</label>
                                </div>
                                @endforeach
                            </div>
                            @endforeach
                        </div>
                    </div>
                    <button class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Create Role</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h6 class="mb-0">Roles</h6></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Role</th><th>Users</th><th style="width:110px">Actions</th></tr></thead>
                    <tbody>
                        @forelse($roles as $role)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $role->display_name }} @if($role->is_system)<span class="badge badge-soft-secondary ms-1">System</span>@endif</div>
                                <div class="text-muted xsmall"><code>{{ $role->name }}</code></div>
                            </td>
                            <td class="small">{{ $role->users_count }}</td>
                            <td>
                                <div class="d-flex gap-1">
                                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#edit-role-{{ $role->id }}" title="Rename"><i class="bi bi-pencil"></i></button>
                                    @unless($role->is_system)
                                    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" onsubmit="return confirm('Delete role \"{{ $role->display_name }}\"? This cannot be undone.')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                        <tr class="collapse" id="edit-role-{{ $role->id }}">
                            <td colspan="3" class="bg-light">
                                <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="row g-2 p-2">
                                    @csrf @method('PUT')
                                    <div class="col-md-8">
                                        <label class="form-label small mb-1">Display Name</label>
                                        <input type="text" name="display_name" class="form-control form-control-sm" maxlength="100" value="{{ $role->display_name }}" {{ $role->is_system ? 'disabled' : 'required' }}>
                                    </div>
                                    <div class="col-md-4">
                                        <button class="btn btn-primary btn-sm mt-3" {{ $role->is_system ? 'disabled' : '' }}><i class="bi bi-save"></i></button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="3"><div class="empty-state py-4"><i class="bi bi-shield-lock"></i><div>No roles found.</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Permission matrix per role --}}
    <div class="col-lg-7">
        @forelse($roles->reject(fn ($r) => $r->name === 'super-admin') as $role)
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">{{ $role->display_name }} <span class="text-muted fw-normal small">— {{ $role->users_count }} users</span></h6>
                <span class="badge badge-soft-secondary">{{ $role->permissions->count() }} permissions</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.roles.permissions', $role) }}">
                    @csrf
                    @foreach($permissions as $group => $perms)
                    <div class="mb-3">
                        <div class="text-muted xsmall text-uppercase fw-bold mb-2">{{ $group }}</div>
                        <div class="row">
                            @foreach($perms as $p)
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $p->id }}" id="perm-{{ $role->id }}-{{ $p->id }}"
                                        {{ $role->permissions->contains('id', $p->id) ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="perm-{{ $role->id }}-{{ $p->id }}">{{ $p->display_name }}</label>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endforeach
                    <button class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Sync Permissions</button>
                </form>
            </div>
        </div>
        @empty
        <div class="card"><div class="empty-state"><i class="bi bi-shield-lock"></i><div>No editable roles.</div></div></div>
        @endforelse
    </div>
</div>
@endsection
