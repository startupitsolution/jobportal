@extends('layouts.dashboard')
@section('title', 'Feature Flags')
@section('page_title', 'Feature Flags')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Feature Flags</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Feature Flags</h4>
        <p class="text-muted mb-0">Toggle platform features on or off without deploying code.</p>
    </div>
</div>

<div class="row g-3">
    @forelse($flags as $flag)
    <div class="col-md-6 col-xl-4">
        <div class="card h-100">
            <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <div class="fw-semibold">{{ $flag->name }}</div>
                        <div class="text-muted xsmall"><code>{{ $flag->key }}</code></div>
                    </div>
                    <span class="badge {{ $flag->is_enabled ? 'badge-soft-success' : 'badge-soft-secondary' }}">
                        {{ $flag->is_enabled ? 'Enabled' : 'Disabled' }}
                    </span>
                </div>
                @if($flag->description)
                <p class="text-muted small flex-grow-1">{{ $flag->description }}</p>
                @else
                <p class="text-muted small flex-grow-1 fst-italic">No description.</p>
                @endif
                <form method="POST" action="{{ route('admin.feature-flags.toggle', $flag) }}" onsubmit="return confirm('{{ $flag->is_enabled ? 'Disable' : 'Enable' }} feature \"{{ $flag->name }}\"?')">
                    @csrf
                    <button class="btn btn-sm {{ $flag->is_enabled ? 'btn-outline-danger' : 'btn-outline-success' }}">
                        <i class="bi {{ $flag->is_enabled ? 'bi-toggle-on' : 'bi-toggle-off' }} me-1"></i>
                        {{ $flag->is_enabled ? 'Disable' : 'Enable' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="card"><div class="empty-state"><i class="bi bi-toggles"></i><div>No feature flags configured.</div></div></div>
    </div>
    @endforelse
</div>
@endsection
