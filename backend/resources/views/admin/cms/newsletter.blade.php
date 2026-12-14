@extends('layouts.dashboard')
@section('title', 'Newsletter Subscribers')
@section('page_title', 'Newsletter Subscribers')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Newsletter</li>
@endsection

@section('content')
@php
    $total = $subscribers->total();
    $active = \App\Models\NewsletterSubscriber::where('is_active', true)->count();
    $unsubscribed = $total - $active;
@endphp

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card"><div class="card-body d-flex align-items-center gap-3">
            <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width:46px;height:46px">
                <i class="bi bi-people fs-5"></i>
            </div>
            <div><div class="fs-4 fw-bold mb-0">{{ number_format($total) }}</div><div class="text-muted small">Total Subscribers</div></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card"><div class="card-body d-flex align-items-center gap-3">
            <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width:46px;height:46px">
                <i class="bi bi-check-circle fs-5"></i>
            </div>
            <div><div class="fs-4 fw-bold mb-0">{{ number_format($active) }}</div><div class="text-muted small">Active</div></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card"><div class="card-body d-flex align-items-center gap-3">
            <div class="rounded-circle bg-secondary-subtle text-secondary d-flex align-items-center justify-content-center" style="width:46px;height:46px">
                <i class="bi bi-person-dash fs-5"></i>
            </div>
            <div><div class="fs-4 fw-bold mb-0">{{ number_format($unsubscribed) }}</div><div class="text-muted small">Unsubscribed</div></div>
        </div></div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <div>
            <h6 class="mb-0 fw-bold">Subscribers</h6>
            <small class="text-muted">People who signed up for job alerts &amp; newsletter updates.</small>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Subscribed</th>
                    <th>Unsubscribed</th>
                </tr>
            </thead>
            <tbody>
                @forelse($subscribers as $sub)
                <tr>
                    <td class="text-muted">{{ $subscribers->firstItem() + $loop->index }}</td>
                    <td class="fw-semibold">{{ $sub->name ?: '—' }}</td>
                    <td><a href="mailto:{{ $sub->email }}">{{ $sub->email }}</a></td>
                    <td>
                        <span class="badge {{ $sub->is_active ? 'bg-success-subtle text-success border' : 'bg-secondary-subtle text-secondary border' }}">
                            {{ $sub->is_active ? 'Active' : 'Unsubscribed' }}
                        </span>
                    </td>
                    <td class="small text-muted">{{ $sub->subscribed_at?->format('d M Y, h:i A') ?? '—' }}</td>
                    <td class="small text-muted">{{ $sub->unsubscribed_at?->format('d M Y, h:i A') ?? '—' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-5">
                        <i class="bi bi-send fs-1 d-block mb-2"></i>
                        No subscribers yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($subscribers->hasPages())
    <div class="card-footer">{{ $subscribers->links() }}</div>
    @endif
</div>
@endsection
