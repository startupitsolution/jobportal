@extends('layouts.dashboard')
@section('title', 'Employers')
@section('page_title', 'Employers')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Employers</li>
@endsection

@php
    $verMeta = [
        'pending'  => ['label' => 'Pending',  'icon' => 'bi-hourglass-split', 'color' => '#B45309',          'bg' => 'rgba(245,158,11,.14)'],
        'verified' => ['label' => 'Verified', 'icon' => 'bi-patch-check',     'color' => 'var(--success)',   'bg' => 'rgba(34,197,94,.12)'],
        'rejected' => ['label' => 'Rejected', 'icon' => 'bi-x-circle',        'color' => 'var(--danger)',    'bg' => 'rgba(239,68,68,.1)'],
    ];
    $verIcon = [
        'pending' => 'bi-hourglass-split', 'verified' => 'bi-patch-check-fill', 'rejected' => 'bi-x-circle-fill',
    ];
    $statusIcon = [
        'active' => 'bi-check-circle-fill', 'suspended' => 'bi-pause-circle-fill',
        'banned' => 'bi-slash-circle-fill', 'deleted' => 'bi-trash-fill',
    ];
    $filtersActive = request()->filled('q') || request()->filled('verification');
@endphp

@push('styles')
<style>
.employers-page .type-chip {
    display: flex; align-items: center; gap: .8rem; padding: .9rem 1.1rem;
    background: #fff; border: 1.5px solid var(--border); border-radius: var(--radius-sm);
    color: var(--text-primary); transition: .15s; height: 100%;
}
.employers-page .type-chip:hover { border-color: var(--primary); transform: translateY(-2px); box-shadow: var(--shadow); }
.employers-page .type-chip.active { border-color: var(--primary); background: var(--gradient-soft); }
.employers-page .tc-icon {
    width: 42px; height: 42px; border-radius: 12px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center; font-size: 1.15rem;
}
.employers-page .tc-count { font-size: 1.25rem; font-weight: 800; line-height: 1.1; }
.employers-page .tc-label { font-size: .78rem; color: var(--text-secondary); font-weight: 600; }

.employers-page .filter-panel .card-body { padding: 1rem 1.25rem; }
.employers-page .filter-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: .8rem; }
.employers-page .filter-head .fh-title { font-size: .82rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--text-secondary); }
.employers-page .search-wrap { position: relative; }
.employers-page .search-wrap i { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: var(--text-secondary); font-size: .9rem; }
.employers-page .search-wrap .form-control { padding-left: 2.3rem; }

.employers-page .list-card .card-header { padding: .9rem 1.25rem; background: #fff; }
.employers-page .count-badge {
    background: rgba(36,71,245,.1); color: var(--primary); font-size: .75rem; font-weight: 700;
    border-radius: 999px; padding: .15rem .6rem;
}

.employers-page .table { --bs-table-hover-bg: rgba(36,71,245,.035); }
.employers-page .table thead th {
    font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em;
    color: var(--text-secondary); border-bottom: 1px solid var(--border);
    padding: .7rem 1rem; background: #FAFBFE; white-space: nowrap;
}
.employers-page .table tbody td { padding: .8rem 1rem; border-color: #F1F2F8; }
.employers-page .user-avatar {
    width: 40px; height: 40px; border-radius: 12px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: .95rem; color: #fff;
    background: linear-gradient(135deg, #7138ED, #9B5CF6);
}
.employers-page .user-avatar img { width: 100%; height: 100%; object-fit: cover; border-radius: 12px; }
.employers-page .co-badge {
    width: 34px; height: 34px; border-radius: 10px; flex-shrink: 0;
    display: inline-flex; align-items: center; justify-content: center;
    background: rgba(36,71,245,.08); color: var(--primary); font-weight: 800; font-size: .8rem;
}
.employers-page .row-action { display: inline-flex; gap: .25rem; }
@media (hover: none) { .employers-page .table .row-action { visibility: visible; } }

.employers-page .emp-card {
    display: flex; align-items: flex-start; gap: .75rem; padding: .9rem 1rem;
    border-bottom: 1px solid #F1F2F8; background: #fff;
}
.employers-page .emp-card:last-child { border-bottom: none; }
.employers-page .ec-name { font-weight: 600; font-size: .9rem; }
.employers-page .ec-mail { font-size: .76rem; color: var(--text-secondary); word-break: break-all; }
.employers-page .ec-company { font-size: .78rem; color: var(--text-secondary); margin-top: .35rem; }
.employers-page .uc-meta { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .5rem; }
.employers-page .icon-btn { width: 34px; height: 34px; }
.employers-page .icon-btn.border-0 { border: 1px solid var(--border) !important; }

.employers-page .empty-state { padding: 3.5rem 1rem; text-align: center; }
.employers-page .empty-state i { font-size: 2.6rem; color: var(--primary); opacity: .5; }

@media (max-width: 767.98px) {
    .employers-page .admin-page-head .btn { padding: .45rem .75rem; font-size: .82rem; }
}
@media (min-width: 768px) {
    .employers-page .table .icon-btn { width: 34px; height: 34px; }
}
</style>
@endpush

@section('content')
<div class="employers-page">

    {{-- Page head --}}
    <div class="admin-page-head">
        <div>
            <h4>Employers</h4>
            <p class="page-desc">Review employer accounts and company verification.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add User</a>
    </div>

    {{-- Quick verification stats --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <a href="{{ route('admin.employers.index', request()->except(['verification', 'page'])) }}" class="type-chip text-decoration-none {{ !request()->filled('verification') ? 'active' : '' }}">
                <span class="tc-icon" style="background:rgba(36,71,245,.1);color:var(--primary)"><i class="bi bi-buildings"></i></span>
                <span><span class="tc-count">{{ number_format($totalEmployers) }}</span><br><span class="tc-label">All Employers</span></span>
            </a>
        </div>
        @foreach($verMeta as $status => $meta)
        <div class="col-6 col-md-3">
            <a href="{{ route('admin.employers.index', array_merge(request()->except(['verification', 'page']), ['verification' => $status])) }}" class="type-chip text-decoration-none {{ request('verification') === $status ? 'active' : '' }}">
                <span class="tc-icon" style="background:{{ $meta['bg'] }};color:{{ $meta['color'] }}"><i class="bi {{ $meta['icon'] }}"></i></span>
                <span><span class="tc-count">{{ number_format($verificationCounts->get($status, 0)) }}</span><br><span class="tc-label">{{ $meta['label'] }}</span></span>
            </a>
        </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="card filter-panel mb-4"><div class="card-body">
        <div class="filter-head">
            <span class="fh-title"><i class="bi bi-funnel me-1"></i>Filters</span>
            @if($filtersActive)
            <a href="{{ route('admin.employers.index') }}" class="small text-decoration-none"><i class="bi bi-x-circle me-1"></i>Clear all</a>
            @endif
        </div>
        <form method="GET" action="{{ route('admin.employers.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-6">
                <label class="form-label small mb-1">Search</label>
                <div class="search-wrap">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" class="form-control" placeholder="Name or email" value="{{ request('q') }}">
                </div>
            </div>
            <div class="col-8 col-md-4">
                <label class="form-label small mb-1">Company verification</label>
                <select name="verification" class="form-select">
                    <option value="">All</option>
                    @foreach(['pending', 'verified', 'rejected'] as $v)
                    <option value="{{ $v }}" {{ request('verification') === $v ? 'selected' : '' }}>{{ ucfirst($v) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-4 col-md-2">
                <button class="btn btn-primary w-100"><i class="bi bi-funnel"></i><span class="d-none d-lg-inline ms-1">Apply</span></button>
            </div>
        </form>
    </div></div>

    {{-- Employers list --}}
    <div class="card list-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <h6 class="mb-0">All Employers</h6>
                <span class="count-badge">{{ number_format($employers->total()) }}</span>
            </div>
        </div>

        {{-- Desktop table --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Employer</th>
                        <th>Company</th>
                        <th>Verification</th>
                        <th>Account</th>
                        <th>Joined</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employers as $user)
                    @php $company = $user->employerProfile?->company; @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="user-avatar">
                                    @if($user->avatar)
                                    <img src="{{ asset('storage/' . $user->avatar) }}" alt="">
                                    @else
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.employers.show', $user) }}" class="cell-main text-decoration-none d-block text-truncate">
                                        {{ $user->name }}
                                        @if($user->email_verified_at)<i class="bi bi-patch-check-fill text-primary" title="Verified" style="font-size:.8rem"></i>@endif
                                    </a>
                                    <div class="cell-sub text-truncate">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($company)
                            <div class="d-flex align-items-center gap-2">
                                <span class="co-badge">{{ strtoupper(substr($company->name, 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <div class="cell-main text-truncate">{{ $company->name }}</div>
                                    <div class="cell-sub">{{ $company->jobs_count ?? 0 }} jobs</div>
                                </div>
                            </div>
                            @else<span class="text-muted small">No company</span>@endif
                        </td>
                        <td>
                            @if($company)
                            <span class="status-badge status-{{ $company->verification_status }}"><i class="bi {{ $verIcon[$company->verification_status] ?? 'bi-circle-fill' }}"></i>{{ ucfirst($company->verification_status) }}</span>
                            @else<span class="text-muted small">—</span>@endif
                        </td>
                        <td><span class="status-badge status-{{ $user->status }}"><i class="bi {{ $statusIcon[$user->status] ?? 'bi-circle-fill' }}"></i>{{ ucfirst($user->status) }}</span></td>
                        <td>
                            <div class="cell-main">{{ $user->created_at->format('M d, Y') }}</div>
                            <div class="cell-sub">{{ $user->created_at->diffForHumans() }}</div>
                        </td>
                        <td class="text-end text-nowrap">
                            <span class="row-action">
                                <a href="{{ route('admin.employers.show', $user) }}" class="icon-btn" title="View"><i class="bi bi-eye"></i></a>
                                @if($company && $company->verification_status !== 'verified')
                                <form method="POST" action="{{ route('admin.employers.verify', $user) }}" class="d-inline" onsubmit="return confirm('Verify {{ addslashes($company->name) }}?')">
                                    @csrf
                                    <button class="icon-btn text-success" title="Verify company"><i class="bi bi-patch-check"></i></button>
                                </form>
                                @endif
                                @if($user->status !== 'suspended' && $user->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.employers.suspend', $user) }}" class="d-inline" onsubmit="return confirm('Suspend {{ addslashes($user->name) }}?')">
                                    @csrf
                                    <button class="icon-btn text-warning" title="Suspend"><i class="bi bi-slash-circle"></i></button>
                                </form>
                                @endif
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6">
                        <div class="empty-state">
                            <i class="bi bi-person-badge d-block mb-3"></i>
                            <h6>No employers found</h6>
                            <p class="text-muted small mb-3">No employers match your current filters.</p>
                            @if($filtersActive)<a href="{{ route('admin.employers.index') }}" class="btn btn-sm btn-outline-primary">Clear filters</a>@endif
                        </div>
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile cards --}}
        <div class="d-md-none">
            @forelse($employers as $user)
            @php $company = $user->employerProfile?->company; @endphp
            <div class="emp-card">
                <div class="user-avatar">
                    @if($user->avatar)
                    <img src="{{ asset('storage/' . $user->avatar) }}" alt="">
                    @else
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                    @endif
                </div>
                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="min-w-0">
                            <a href="{{ route('admin.employers.show', $user) }}" class="ec-name text-decoration-none d-block text-truncate">{{ $user->name }}</a>
                            <div class="ec-mail">{{ $user->email }}</div>
                        </div>
                        <span class="d-flex gap-1 flex-shrink-0">
                            <a href="{{ route('admin.employers.show', $user) }}" class="icon-btn" title="View"><i class="bi bi-eye"></i></a>
                            @if($company && $company->verification_status !== 'verified')
                            <form method="POST" action="{{ route('admin.employers.verify', $user) }}" class="d-inline" onsubmit="return confirm('Verify {{ addslashes($company->name) }}?')">
                                @csrf
                                <button class="icon-btn text-success" title="Verify company"><i class="bi bi-patch-check"></i></button>
                            </form>
                            @endif
                        </span>
                    </div>
                    @if($company)
                    <div class="ec-company"><i class="bi bi-building me-1"></i>{{ $company->name }} · {{ $company->jobs_count ?? 0 }} jobs</div>
                    @endif
                    <div class="uc-meta">
                        @if($company)
                        <span class="status-badge status-{{ $company->verification_status }}"><i class="bi {{ $verIcon[$company->verification_status] ?? 'bi-circle-fill' }}"></i>{{ ucfirst($company->verification_status) }}</span>
                        @endif
                        <span class="status-badge status-{{ $user->status }}"><i class="bi {{ $statusIcon[$user->status] ?? 'bi-circle-fill' }}"></i>{{ ucfirst($user->status) }}</span>
                        <span class="badge badge-soft-secondary"><i class="bi bi-calendar3 me-1"></i>{{ $user->created_at->format('M d, Y') }}</span>
                    </div>
                </div>
            </div>
            @empty
            <div class="empty-state">
                <i class="bi bi-person-badge d-block mb-3"></i>
                <h6>No employers found</h6>
                <p class="text-muted small mb-3">No employers match your current filters.</p>
                @if($filtersActive)<a href="{{ route('admin.employers.index') }}" class="btn btn-sm btn-outline-primary">Clear filters</a>@endif
            </div>
            @endforelse
        </div>

        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-muted small">
                Showing {{ $employers->firstItem() ?? 0 }}–{{ $employers->lastItem() ?? 0 }} of {{ number_format($employers->total()) }} employers
            </span>
            {{ $employers->links() }}
        </div>
    </div>
</div>
@endsection
