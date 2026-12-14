@extends('layouts.dashboard')
@section('title', 'Subscription Plans')
@section('page_title', 'Subscription Plans')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.plans.index') }}">Billing</a></li>
    <li class="breadcrumb-item active">Subscription Plans</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Subscription Plans</h4>
        <p class="text-muted mb-0">{{ $plans->count() }} plan(s) configured</p>
    </div>
    <a href="{{ route('admin.plans.create') }}" class="btn btn-primary"><i class="bi bi-plus me-1"></i>New Plan</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Plan</th>
                    <th>Price</th>
                    <th>Duration</th>
                    <th>Target</th>
                    <th class="text-center">Features</th>
                    <th class="text-center">Subscribers</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($plans as $plan)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div>
                                <div class="fw-semibold">
                                    {{ $plan->name }}
                                    @if($plan->is_featured)<span class="badge badge-soft-warning ms-1">Featured</span>@endif
                                </div>
                                <div class="text-muted small">{{ $plan->slug }}</div>
                                @if($plan->description)<div class="text-muted small text-truncate" style="max-width:260px">{{ $plan->description }}</div>@endif
                            </div>
                        </div>
                    </td>
                    <td class="fw-semibold">
                        {{ $plan->currency === 'INR' ? '₹' : ($plan->currency ?: '₹') }}{{ number_format($plan->price, 2) }}
                    </td>
                    <td>
                        {{ $plan->duration_value }} {{ Str::plural($plan->duration_unit, $plan->duration_value) }}
                        @if($plan->trial_days)<div class="text-muted small">{{ $plan->trial_days }}-day trial</div>@endif
                    </td>
                    <td class="text-capitalize">{{ $plan->target }}</td>
                    <td class="text-center">
                        <span class="badge badge-soft-info">{{ $plan->features->count() }}</span>
                    </td>
                    <td class="text-center">
                        <span class="badge badge-soft-primary" title="Total subscriptions">{{ $plan->subscriptions_count }}</span>
                        <span class="badge badge-soft-success ms-1" title="Active subscriptions">{{ $plan->active_subscriptions_count }} active</span>
                    </td>
                    <td>
                        <span class="status-badge status-{{ $plan->is_active ? 'active' : 'inactive' }}">{{ $plan->is_active ? 'Active' : 'Inactive' }}</span>
                    </td>
                    <td class="text-end">
                        <a href="{{ route('admin.plans.edit', $plan) }}" class="icon-btn" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('admin.plans.toggle', $plan) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="icon-btn border-0 bg-transparent" title="{{ $plan->is_active ? 'Deactivate' : 'Activate' }}">
                                <i class="bi bi-{{ $plan->is_active ? 'pause-circle' : 'play-circle' }}"></i>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" class="d-inline" onsubmit="return confirm('Delete plan &quot;{{ $plan->name }}&quot;? This cannot be undone.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="icon-btn border-0 bg-transparent text-danger" title="Delete"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-5">
                    <i class="bi bi-gem fs-2 d-block mb-2"></i>No subscription plans yet. Create your first plan to start selling subscriptions.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
