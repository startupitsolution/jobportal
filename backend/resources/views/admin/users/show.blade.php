@extends('layouts.dashboard')
@section('title', $user->name)
@section('page_title', 'User Details')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Users</a></li>
    <li class="breadcrumb-item active">{{ $user->name }}</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">{{ $user->name }}</h4>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        {{-- Profile card --}}
        <div class="card mb-4"><div class="card-body text-center">
            @if($user->avatar)
            <img src="{{ asset('storage/' . $user->avatar) }}" class="avatar-md mb-3" alt="{{ $user->name }}">
            @else
            <div class="candidate-avatar mx-auto mb-3" style="width:72px;height:72px;font-size:1.8rem;">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
            @endif
            <h5 class="mb-1">{{ $user->name }}</h5>
            <div class="text-muted small mb-2">{{ $user->email }}</div>
            <span class="status-badge status-{{ $user->status }}">{{ ucfirst($user->status) }}</span>
            <div class="mt-2"><span class="badge badge-soft-info text-capitalize">{{ $user->user_type }}</span></div>

            <hr>
            <div class="text-start small">
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Phone</span><span>{{ $user->phone ?? '—' }}</span></div>
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Joined</span><span>{{ $user->created_at->format('M d, Y') }}</span></div>
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Last login</span><span>{{ $user->last_login_at?->format('M d, Y H:i') ?? 'Never' }}</span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Email verified</span><span>{{ $user->email_verified_at ? 'Yes' : 'No' }}</span></div>
            </div>
        </div></div>

        {{-- Stats --}}
        <div class="card"><div class="card-body">
            <h6 class="card-title">Activity</h6>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Applications</span><strong>{{ $stats['applications'] }}</strong></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Jobs posted</span><strong>{{ $stats['jobs_posted'] }}</strong></div>
            <div class="d-flex justify-content-between"><span class="text-muted">Total payments</span><strong>₹{{ number_format($stats['payments'], 0) }}</strong></div>
        </div></div>
    </div>

    <div class="col-lg-8">
        {{-- Company / profile info --}}
        @if($user->employerProfile && $user->employerProfile->company)
        @php $company = $user->employerProfile->company; @endphp
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Company</h6>
            <div class="d-flex align-items-center gap-3">
                @if($company->logo)
                <img src="{{ asset('storage/' . $company->logo) }}" class="avatar-md" alt="">
                @else
                <div class="candidate-avatar" style="width:48px;height:48px;font-size:1.2rem;">{{ strtoupper(substr($company->name, 0, 1)) }}</div>
                @endif
                <div>
                    <div class="fw-semibold">{{ $company->name }}</div>
                    <div class="text-muted small">{{ $company->website ?? '' }} {{ $company->headquarters ? '· ' . $company->headquarters : '' }}</div>
                </div>
                <span class="status-badge status-{{ $company->verification_status }} ms-auto">{{ ucfirst($company->verification_status) }}</span>
            </div>
            @if($user->employerProfile->designation)
            <div class="text-muted small mt-2">Designation: {{ $user->employerProfile->designation }}{{ $user->employerProfile->is_owner ? ' (Owner)' : '' }}</div>
            @endif
        </div></div>
        @endif

        {{-- Roles management --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Roles</h6>
            <form method="POST" action="{{ route('admin.users.roles', $user) }}">
                @csrf
                <div class="row g-2 mb-3">
                    @forelse($user->roles as $role)
                    <div class="col-auto"><span class="badge badge-soft-primary">{{ $role->display_name }}</span></div>
                    @empty
                    <div class="col-12 text-muted small">No roles assigned.</div>
                    @endforelse
                </div>
                <label class="form-label small fw-semibold">Assign roles</label>
                <div class="row g-2">
                    @php $allRoles = \App\Models\Role::orderBy('display_name')->get(); $current = $user->roles->pluck('id')->all(); @endphp
                    @forelse($allRoles as $role)
                    <div class="col-md-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="roles[]" value="{{ $role->id }}" id="role{{ $role->id }}"
                                {{ in_array($role->id, $current) ? 'checked' : '' }}>
                            <label class="form-check-label" for="role{{ $role->id }}">{{ $role->display_name }}</label>
                        </div>
                    </div>
                    @empty
                    <div class="col-12 text-muted small">No roles defined.</div>
                    @endforelse
                </div>
                <button class="btn btn-sm btn-primary mt-3"><i class="bi bi-check-lg me-1"></i>Save Roles</button>
            </form>
        </div></div>

        {{-- Status management --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title">Account Status</h6>
            <form method="POST" action="{{ route('admin.users.status', $user) }}" class="d-flex gap-2 align-items-end">
                @csrf
                <div class="flex-grow-1">
                    <label class="form-label small">Set status</label>
                    <select name="status" class="form-select">
                        @foreach(['active', 'suspended', 'banned', 'deleted'] as $s)
                        <option value="{{ $s }}" {{ $user->status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-outline-primary" {{ $user->id === auth()->id() ? 'disabled title="Cannot change your own status"' : '' }}>
                    <i class="bi bi-arrow-repeat me-1"></i>Update
                </button>
            </form>
            @if($user->id === auth()->id())<div class="form-text">You cannot change your own status.</div>@endif
        </div></div>

        {{-- Login history --}}
        <div class="card"><div class="card-body">
            <h6 class="card-title">Recent Logins</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>When</th><th>IP</th><th>Device</th><th>Result</th></tr></thead>
                    <tbody>
                        @forelse($user->loginHistories as $login)
                        <tr>
                            <td class="text-muted small">{{ $login->logged_in_at?->format('M d, Y H:i') ?? '—' }}</td>
                            <td class="small">{{ $login->ip_address ?? '—' }}</td>
                            <td class="small text-truncate" style="max-width:180px" title="{{ $login->user_agent }}">{{ $login->device_type ?? Str::limit($login->user_agent, 30) }}</td>
                            <td><span class="status-badge status-{{ $login->successful ? 'active' : 'banned' }}">{{ $login->successful ? 'Success' : 'Failed' }}</span></td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No login history.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>

{{-- Danger zone --}}
<div class="card border-danger mt-4"><div class="card-body">
    <h6 class="card-title text-danger">Danger Zone</h6>
    <p class="text-muted small mb-2">Permanently delete this user and their data. This cannot be undone.</p>
    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete user {{ addslashes($user->name) }} permanently?')">
        @csrf
        @method('DELETE')
        <button class="btn btn-outline-danger" {{ $user->id === auth()->id() ? 'disabled' : '' }}>
            <i class="bi bi-trash me-1"></i>Delete User
        </button>
        @if($user->id === auth()->id())<span class="text-muted small ms-2">You cannot delete yourself.</span>@endif
    </form>
</div></div>
@endsection
