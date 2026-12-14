@extends('layouts.dashboard')
@section('title', 'Users')
@section('page_title', 'Users')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Users</li>
@endsection

@php
    $typeMeta = [
        'candidate' => ['label' => 'Candidates', 'icon' => 'bi-person',       'color' => 'var(--primary)',   'bg' => 'rgba(36,71,245,.1)'],
        'employer'  => ['label' => 'Employers',  'icon' => 'bi-buildings',    'color' => 'var(--secondary)', 'bg' => 'rgba(113,56,237,.1)'],
        'admin'     => ['label' => 'Admins',     'icon' => 'bi-shield-check', 'color' => '#B45309',          'bg' => 'rgba(245,158,11,.14)'],
    ];
    $filtersActive = request()->filled('q') || request()->filled('type') || request()->filled('status')
        || request()->filled('role') || request()->boolean('trashed');
    $statusIcon = [
        'active' => 'bi-check-circle-fill', 'suspended' => 'bi-pause-circle-fill',
        'banned' => 'bi-slash-circle-fill', 'deleted' => 'bi-trash-fill',
    ];
    $typeBadge = [
        'candidate' => ['badge-soft-primary', 'bi-person'],
        'employer'  => ['badge-soft-accent', 'bi-buildings'],
        'admin'     => ['badge-soft-warning', 'bi-shield-check'],
    ];
@endphp

@push('styles')
<style>
.users-page .type-chip {
    display: flex; align-items: center; gap: .8rem; padding: .9rem 1.1rem;
    background: #fff; border: 1.5px solid var(--border); border-radius: var(--radius-sm);
    color: var(--text-primary); transition: .15s; height: 100%;
}
.users-page .type-chip:hover { border-color: var(--primary); transform: translateY(-2px); box-shadow: var(--shadow); }
.users-page .type-chip.active { border-color: var(--primary); background: var(--gradient-soft); }
.users-page .tc-icon {
    width: 42px; height: 42px; border-radius: 12px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center; font-size: 1.15rem;
}
.users-page .tc-count { font-size: 1.25rem; font-weight: 800; line-height: 1.1; }
.users-page .tc-label { font-size: .78rem; color: var(--text-secondary); font-weight: 600; }

.users-page .filter-panel .card-body { padding: 1rem 1.25rem; }
.users-page .filter-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: .8rem; }
.users-page .filter-head .fh-title { font-size: .82rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--text-secondary); }
.users-page .search-wrap { position: relative; }
.users-page .search-wrap i { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: var(--text-secondary); font-size: .9rem; }
.users-page .search-wrap .form-control { padding-left: 2.3rem; }

.users-page .list-card .card-header { padding: .9rem 1.25rem; background: #fff; }
.users-page .count-badge {
    background: rgba(36,71,245,.1); color: var(--primary); font-size: .75rem; font-weight: 700;
    border-radius: 999px; padding: .15rem .6rem;
}
.users-page .selected-pill {
    display: none; align-items: center; gap: .3rem;
    background: var(--gradient); color: #fff; font-size: .72rem; font-weight: 700;
    border-radius: 999px; padding: .18rem .6rem;
}
.users-page .selected-pill.show { display: inline-flex; }

.users-page .table { --bs-table-hover-bg: rgba(36,71,245,.035); }
.users-page .table thead th {
    font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em;
    color: var(--text-secondary); border-bottom: 1px solid var(--border);
    padding: .7rem 1rem; background: #FAFBFE; white-space: nowrap;
}
.users-page .table tbody td { padding: .8rem 1rem; border-color: #F1F2F8; }
.users-page .user-avatar {
    width: 40px; height: 40px; border-radius: 12px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: .95rem; color: #fff; background: var(--gradient);
}
.users-page .user-avatar.employer { background: linear-gradient(135deg, #7138ED, #9B5CF6); }
.users-page .user-avatar.admin { background: linear-gradient(135deg, #10113D, #2447F5); }
.users-page .user-avatar img { width: 100%; height: 100%; object-fit: cover; border-radius: 12px; }
.users-page .type-badge { display: inline-flex; align-items: center; gap: .3rem; }
.users-page .row-action { display: inline-flex; gap: .25rem; }
@media (hover: none) { .users-page .table .row-action { visibility: visible; } }

.users-page .user-card {
    display: flex; align-items: flex-start; gap: .75rem; padding: .9rem 1rem;
    border-bottom: 1px solid #F1F2F8; background: #fff;
}
.users-page .user-card:last-child { border-bottom: none; }
.users-page .user-card .uc-check { margin-top: .7rem; }
.users-page .uc-name { font-weight: 600; font-size: .9rem; }
.users-page .uc-mail { font-size: .76rem; color: var(--text-secondary); word-break: break-all; }
.users-page .uc-meta { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .5rem; }

.users-page .empty-state { padding: 3.5rem 1rem; text-align: center; }
.users-page .empty-state i { font-size: 2.6rem; color: var(--primary); opacity: .5; }

@media (max-width: 767.98px) {
    .users-page .admin-page-head .btn { padding: .45rem .75rem; font-size: .82rem; }
    .users-page .list-card .card-header { flex-direction: column; align-items: flex-start !important; gap: .6rem; }
}
</style>
@endpush

@section('content')
<div class="users-page">

    {{-- Page head --}}
    <div class="admin-page-head">
        <div>
            <h4>Users</h4>
            <p class="page-desc">Manage candidates, employers and staff accounts.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.users.export', request()->query()) }}" class="btn btn-outline-secondary"><i class="bi bi-download me-1"></i>Export CSV</a>
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add User</a>
        </div>
    </div>

    {{-- Quick type stats --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <a href="{{ route('admin.users.index', request()->except(['type', 'page'])) }}" class="type-chip text-decoration-none {{ !request()->filled('type') ? 'active' : '' }}">
                <span class="tc-icon" style="background:rgba(100,116,139,.12);color:#475569"><i class="bi bi-people"></i></span>
                <span><span class="tc-count">{{ number_format($typeCounts->sum()) }}</span><br><span class="tc-label">All Users</span></span>
            </a>
        </div>
        @foreach($typeMeta as $type => $meta)
        <div class="col-6 col-md-3">
            <a href="{{ route('admin.users.index', array_merge(request()->except(['type', 'page']), ['type' => $type])) }}" class="type-chip text-decoration-none {{ request('type') === $type ? 'active' : '' }}">
                <span class="tc-icon" style="background:{{ $meta['bg'] }};color:{{ $meta['color'] }}"><i class="bi {{ $meta['icon'] }}"></i></span>
                <span><span class="tc-count">{{ number_format($typeCounts->get($type, 0)) }}</span><br><span class="tc-label">{{ $meta['label'] }}</span></span>
            </a>
        </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="card filter-panel mb-4"><div class="card-body">
        <div class="filter-head">
            <span class="fh-title"><i class="bi bi-funnel me-1"></i>Filters</span>
            @if($filtersActive)
            <a href="{{ route('admin.users.index') }}" class="small text-decoration-none"><i class="bi bi-x-circle me-1"></i>Clear all</a>
            @endif
        </div>
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small mb-1">Search</label>
                <div class="search-wrap">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" class="form-control" placeholder="Name, email or phone" value="{{ request('q') }}">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Type</label>
                <select name="type" class="form-select">
                    <option value="">All types</option>
                    @foreach(['candidate', 'employer', 'admin'] as $t)
                    <option value="{{ $t }}" {{ request('type') === $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Status</label>
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach(['active', 'suspended', 'banned', 'deleted'] as $s)
                    <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small mb-1">Role</label>
                <select name="role" class="form-select">
                    <option value="">All roles</option>
                    @foreach($roles as $role)
                    <option value="{{ $role->name }}" {{ request('role') === $role->name ? 'selected' : '' }}>{{ $role->display_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2 d-flex align-items-end gap-2">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="trashed" value="1" id="trashed" {{ request()->boolean('trashed') ? 'checked' : '' }}>
                    <label class="form-check-label small" for="trashed">Show deleted</label>
                </div>
                <button class="btn btn-primary ms-auto" title="Apply filters"><i class="bi bi-funnel"></i><span class="d-none d-lg-inline ms-1">Apply</span></button>
            </div>
        </form>
    </div></div>

    {{-- Users list + bulk actions --}}
    <form method="POST" action="{{ route('admin.users.bulk') }}" id="bulkForm">
        @csrf
        <div class="card list-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="mb-0">All Users</h6>
                    <span class="count-badge">{{ number_format($users->total()) }}</span>
                    <span class="selected-pill" id="selectedPill"><i class="bi bi-check2-square"></i><span id="selectedCount">0</span> selected</span>
                </div>
                <div class="d-flex gap-2">
                    <select name="action" class="form-select form-select-sm" style="width:auto" required>
                        <option value="">Bulk action…</option>
                        <option value="activate">Activate</option>
                        <option value="suspend">Suspend</option>
                        <option value="ban">Ban</option>
                        <option value="delete">Delete</option>
                    </select>
                    <button type="submit" id="bulkApply" class="btn btn-sm btn-outline-danger" disabled
                            onclick="return confirm('Apply this action to all selected users?')"><i class="bi bi-check2"></i> Apply</button>
                </div>
            </div>

            {{-- Desktop table --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:40px"><input type="checkbox" class="form-check-input" id="checkAll" aria-label="Select all"></th>
                            <th>User</th>
                            <th>Roles</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                        @php $tb = $typeBadge[$user->user_type] ?? ['badge-soft-secondary', 'bi-person']; @endphp
                        <tr>
                            <td><input type="checkbox" name="ids[]" value="{{ $user->id }}" class="form-check-input row-check" aria-label="Select {{ $user->name }}"></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="user-avatar {{ $user->user_type }}">
                                        @if($user->avatar)
                                        <img src="{{ asset('storage/' . $user->avatar) }}" alt="">
                                        @else
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.users.show', $user) }}" class="cell-main text-decoration-none d-block text-truncate">
                                            {{ $user->name }}
                                            @if($user->email_verified_at)<i class="bi bi-patch-check-fill text-primary" title="Verified" style="font-size:.8rem"></i>@endif
                                        </a>
                                        <div class="cell-sub text-truncate">{{ $user->email }}{{ $user->trashed() ? ' · deleted' : '' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @forelse($user->roles as $role)
                                <span class="badge badge-soft-primary">{{ $role->display_name }}</span>
                                @empty<span class="text-muted small">—</span>@endforelse
                            </td>
                            <td><span class="badge type-badge {{ $tb[0] }}"><i class="bi {{ $tb[1] }}"></i>{{ ucfirst($user->user_type) }}</span></td>
                            <td><span class="status-badge status-{{ $user->status }}"><i class="bi {{ $statusIcon[$user->status] ?? 'bi-circle-fill' }}"></i>{{ ucfirst($user->status) }}</span></td>
                            <td>
                                <div class="cell-main">{{ $user->created_at->format('M d, Y') }}</div>
                                <div class="cell-sub">{{ $user->created_at->diffForHumans() }}</div>
                            </td>
                            <td class="text-end">
                                <span class="row-action">
                                    <a href="{{ route('admin.users.show', $user) }}" class="icon-btn" title="View"><i class="bi bi-eye"></i></a>
                                    <a href="{{ route('admin.users.edit', $user) }}" class="icon-btn" title="Edit"><i class="bi bi-pencil"></i></a>
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7">
                            <div class="empty-state">
                                <i class="bi bi-people d-block mb-3"></i>
                                <h6>No users found</h6>
                                <p class="text-muted small mb-3">No users match your current filters.</p>
                                @if($filtersActive)<a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-primary">Clear filters</a>@endif
                            </div>
                        </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile cards --}}
            <div class="d-md-none">
                @forelse($users as $user)
                @php $tb = $typeBadge[$user->user_type] ?? ['badge-soft-secondary', 'bi-person']; @endphp
                <div class="user-card">
                    <input type="checkbox" name="ids[]" value="{{ $user->id }}" class="form-check-input row-check uc-check" aria-label="Select {{ $user->name }}">
                    <div class="user-avatar {{ $user->user_type }}">
                        @if($user->avatar)
                        <img src="{{ asset('storage/' . $user->avatar) }}" alt="">
                        @else
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                        @endif
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('admin.users.show', $user) }}" class="uc-name text-decoration-none d-block text-truncate">{{ $user->name }}</a>
                                <div class="uc-mail">{{ $user->email }}{{ $user->trashed() ? ' · deleted' : '' }}</div>
                            </div>
                            <span class="d-flex gap-1 flex-shrink-0">
                                <a href="{{ route('admin.users.show', $user) }}" class="icon-btn" style="width:34px;height:34px" title="View"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('admin.users.edit', $user) }}" class="icon-btn" style="width:34px;height:34px" title="Edit"><i class="bi bi-pencil"></i></a>
                            </span>
                        </div>
                        <div class="uc-meta">
                            <span class="badge type-badge {{ $tb[0] }}"><i class="bi {{ $tb[1] }}"></i>{{ ucfirst($user->user_type) }}</span>
                            <span class="status-badge status-{{ $user->status }}"><i class="bi {{ $statusIcon[$user->status] ?? 'bi-circle-fill' }}"></i>{{ ucfirst($user->status) }}</span>
                            @foreach($user->roles as $role)<span class="badge badge-soft-primary">{{ $role->display_name }}</span>@endforeach
                            <span class="badge badge-soft-secondary"><i class="bi bi-calendar3 me-1"></i>{{ $user->created_at->format('M d, Y') }}</span>
                        </div>
                    </div>
                </div>
                @empty
                <div class="empty-state">
                    <i class="bi bi-people d-block mb-3"></i>
                    <h6>No users found</h6>
                    <p class="text-muted small mb-3">No users match your current filters.</p>
                    @if($filtersActive)<a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-primary">Clear filters</a>@endif
                </div>
                @endforelse
            </div>

            <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="text-muted small">
                    Showing {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} of {{ number_format($users->total()) }} users
                </span>
                {{ $users->links() }}
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var checkAll = document.getElementById('checkAll');
    var pill = document.getElementById('selectedPill');
    var countEl = document.getElementById('selectedCount');
    var applyBtn = document.getElementById('bulkApply');

    function refresh() {
        var checks = document.querySelectorAll('.row-check');
        var checked = document.querySelectorAll('.row-check:checked');
        countEl.textContent = checked.length;
        pill.classList.toggle('show', checked.length > 0);
        applyBtn.disabled = checked.length === 0;
        if (checkAll) checkAll.checked = checks.length > 0 && checked.length === checks.length;
    }

    if (checkAll) {
        checkAll.addEventListener('change', function () {
            document.querySelectorAll('.row-check').forEach(function (c) { c.checked = checkAll.checked; });
            refresh();
        });
    }
    document.querySelectorAll('.row-check').forEach(function (c) {
        c.addEventListener('change', refresh);
    });
    refresh();
})();
</script>
@endpush
