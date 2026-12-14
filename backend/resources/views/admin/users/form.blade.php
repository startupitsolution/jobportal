@extends('layouts.dashboard')
@php $isEdit = $user->exists; @endphp
@section('title', $isEdit ? 'Edit User' : 'Add User')
@section('page_title', $isEdit ? 'Edit User' : 'Add User')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Users</a></li>
    <li class="breadcrumb-item active">{{ $isEdit ? 'Edit' : 'Create' }}</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">{{ $isEdit ? 'Edit: ' . $user->name : 'Add New User' }}</h4>
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form method="POST" action="{{ $isEdit ? route('admin.users.update', $user) : route('admin.users.store') }}">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4"><div class="card-body">
                <h6 class="card-title mb-3">Account Details</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required maxlength="150">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}" maxlength="20">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">User Type <span class="text-danger">*</span></label>
                        <select name="user_type" class="form-select" required>
                            @foreach(['candidate', 'employer', 'admin'] as $t)
                            <option value="{{ $t }}" {{ old('user_type', $user->user_type) === $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            @foreach(['active', 'suspended', 'banned', 'deleted'] as $s)
                            <option value="{{ $s }}" {{ old('status', $user->status ?? 'active') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                        @if(!$isEdit)<div class="form-text">New users are email-verified automatically.</div>@endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Password {{ $isEdit ? '' : '<span class="text-danger">*</span>' }}</label>
                        <input type="password" name="password" class="form-control" {{ $isEdit ? '' : 'required' }} minlength="8" autocomplete="new-password">
                        @if($isEdit)<div class="form-text">Leave blank to keep current password.</div>@endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Confirm Password {{ $isEdit ? '' : '<span class="text-danger">*</span>' }}</label>
                        <input type="password" name="password_confirmation" class="form-control" {{ $isEdit ? '' : 'required' }} minlength="8" autocomplete="new-password">
                    </div>
                </div>
            </div></div>

            <div class="card"><div class="card-body">
                <h6 class="card-title mb-1">Roles</h6>
                <p class="text-muted small">Assign one or more roles to control permissions.</p>
                <div class="row g-2">
                    @php $assigned = old('roles', $isEdit ? $user->roles->pluck('id')->all() : []); @endphp
                    @forelse($roles as $role)
                    <div class="col-md-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="roles[]" value="{{ $role->id }}" id="role{{ $role->id }}"
                                {{ in_array($role->id, (array) $assigned) ? 'checked' : '' }} {{ $role->is_system ? 'data-system="1"' : '' }}>
                            <label class="form-check-label" for="role{{ $role->id }}">
                                <strong>{{ $role->display_name }}</strong>
                                <span class="text-muted small d-block">{{ $role->description ?: $role->name }}</span>
                            </label>
                        </div>
                    </div>
                    @empty
                    <div class="col-12 text-muted">No roles defined yet.</div>
                    @endforelse
                </div>
            </div></div>
        </div>

        <div class="col-lg-4">
            <div class="card"><div class="card-body">
                <h6 class="card-title">Summary</h6>
                @if($isEdit)
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Joined</span><strong>{{ $user->created_at->format('M d, Y') }}</strong></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Last login</span><strong>{{ $user->last_login_at?->format('M d, Y') ?? 'Never' }}</strong></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Email verified</span><strong>{{ $user->email_verified_at ? 'Yes' : 'No' }}</strong></div>
                @else
                <p class="text-muted small mb-0">Fill in the details and save to create the account.</p>
                @endif
            </div></div>
            <div class="d-grid gap-2 mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ $isEdit ? 'Update User' : 'Create User' }}</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </div>
</form>
@endsection
