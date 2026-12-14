@extends('layouts.dashboard')
@section('title', 'Team Management')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Team')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Team</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1 fw-800">Team Members</h4>
        <p class="text-muted mb-0">
            @if($limit !== null)
                <i class="bi bi-people me-1"></i>{{ $members->where('is_active', true)->count() }} of {{ $members->where('is_active', true)->count() + $limit }} seats used
            @else
                <i class="bi bi-people me-1"></i>{{ $members->count() }} member{{ $members->count() === 1 ? '' : 's' }} · Unlimited seats on your plan
            @endif
        </p>
    </div>
</div>

<div class="row g-4">
    {{-- Members table --}}
    <div class="col-lg-8">
        <div class="card"><div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th>Member</th><th>Role</th><th>Status</th><th>Joined</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($members as $member)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="candidate-avatar sm">
                                        @if($member->user?->avatar)<img src="{{ asset('storage/'.$member->user->avatar) }}" alt="">@else{{ strtoupper(substr($member->user?->name ?? '?',0,1)) }}@endif
                                    </div>
                                    <div>
                                        <div class="fw-semibold">{{ $member->user?->name ?? 'Unknown' }}</div>
                                        <div class="text-muted xsmall">{{ $member->user?->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge badge-soft-{{ $member->role === 'owner' ? 'warning' : ($member->role === 'admin' ? 'danger' : ($member->role === 'recruiter' ? 'info' : 'secondary')) }} text-capitalize"><i class="bi bi-{{ $member->role === 'owner' ? 'crown' : ($member->role === 'admin' ? 'shield-lock' : ($member->role === 'recruiter' ? 'person-badge' : 'eye')) }} me-1"></i>{{ $member->role }}</span></td>
                            <td>
                                @if($member->is_active)
                                <span class="status-badge status-active"><i class="bi bi-check-circle"></i> Active</span>
                                @else
                                <span class="status-badge status-paused"><i class="bi bi-pause-circle"></i> Inactive</span>
                                @endif
                            </td>
                            <td class="text-muted small">{{ $member->joined_at?->format('d M Y') ?? $member->invited_at?->format('d M Y') ?? '-' }}</td>
                            <td class="text-end">
                                @if($member->role !== 'owner')
                                <div class="d-flex gap-1 justify-content-end">
                                    <form method="POST" action="{{ route('employer.team.toggle', $member) }}" onsubmit="return confirm('{{ $member->is_active ? 'Deactivate' : 'Activate' }} {{ $member->user?->name }}?')">
                                        @csrf
                                        <button class="btn btn-sm {{ $member->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}" title="{{ $member->is_active ? 'Deactivate' : 'Activate' }}">
                                            <i class="bi bi-{{ $member->is_active ? 'pause' : 'play' }}-fill"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('employer.team.remove', $member) }}" onsubmit="return confirm('Remove {{ $member->user?->name }} from the team? They will lose access.')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Remove"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                                @else
                                <span class="text-muted xsmall">Owner</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5"><div class="empty-state py-4"><i class="bi bi-people"></i><p class="small mb-0">No team members yet. Invite your first teammate.</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>

    {{-- Invite form --}}
    <div class="col-lg-4">
        <div class="card"><div class="card-body">
            <h6 class="card-title">Invite Team Member</h6>
            @if($limit !== null && $limit <= 0)
            <div class="alert alert-warning small"><i class="bi bi-exclamation-triangle me-1"></i>Your plan's team member limit is reached. <a href="{{ route('employer.subscription.index') }}">Upgrade</a> to add more.</div>
            @endif
            <form method="POST" action="{{ route('employer.team.invite') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" maxlength="150" placeholder="e.g. Priya Sharma" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="member@company.com" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Role <span class="text-danger">*</span></label>
                    <select name="role" class="form-select @error('role') is-invalid @enderror" required>
                        <option value="admin" @selected(old('role') === 'admin')>Admin — full access</option>
                        <option value="recruiter" @selected(old('role') === 'recruiter')>Recruiter — jobs & applicants</option>
                        <option value="viewer" @selected(old('role') === 'viewer')>Viewer — read only</option>
                    </select>
                    @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="btn btn-primary w-100" @disabled($limit !== null && $limit <= 0)><i class="bi bi-person-plus me-1"></i>Add Member</button>
            </form>
            <p class="text-muted xsmall mt-3 mb-0">New members are notified by email and can log in immediately.</p>
        </div></div>

        <div class="card mt-4"><div class="card-body">
            <h6 class="card-title">Roles</h6>
            <ul class="list-unstyled small mb-0">
                <li class="mb-2"><strong>Admin</strong> — manage jobs, applicants, team and billing.</li>
                <li class="mb-2"><strong>Recruiter</strong> — post jobs and manage applicants.</li>
                <li><strong>Viewer</strong> — view dashboards and reports only.</li>
            </ul>
        </div></div>
    </div>
</div>
@endsection
