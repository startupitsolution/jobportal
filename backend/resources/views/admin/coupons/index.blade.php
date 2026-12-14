@extends('layouts.dashboard')
@section('title', 'Coupons')
@section('page_title', 'Coupons')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.coupons.index') }}">Billing</a></li>
    <li class="breadcrumb-item active">Coupons</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Coupons</h4>
        <p class="text-muted mb-0">{{ $coupons->total() }} coupon(s)</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#couponModal" onclick="openCouponModal()">
        <i class="bi bi-plus me-1"></i>New Coupon
    </button>
</div>

{{-- Filters --}}
<div class="card mb-4"><div class="card-body">
    <form method="GET" action="{{ route('admin.coupons.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Search</label>
            <input type="text" name="q" class="form-control" placeholder="Code or description" value="{{ request('q') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Applies To</label>
            <select name="applies_to" class="form-select">
                <option value="">All audiences</option>
                @foreach(['all', 'candidate', 'employer'] as $a)
                <option value="{{ $a }}" {{ request('applies_to') === $a ? 'selected' : '' }}>{{ ucfirst($a) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
            <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x"></i></a>
        </div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Discount</th>
                    <th>Usage</th>
                    <th>Applies To</th>
                    <th>Validity</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($coupons as $coupon)
                <tr>
                    <td>
                        <span class="fw-bold font-monospace">{{ $coupon->code }}</span>
                        @if($coupon->description)<div class="text-muted small">{{ $coupon->description }}</div>@endif
                    </td>
                    <td>
                        @if($coupon->type === 'percentage')
                        {{ rtrim(rtrim(number_format($coupon->value, 2), '0'), '.') }}%
                        @else
                        {{ $coupon->value == (int) $coupon->value ? number_format($coupon->value) : number_format($coupon->value, 2) }}
                        @endif
                        @if($coupon->max_discount)<div class="text-muted small">max {{ number_format($coupon->max_discount, 2) }}</div>@endif
                        @if($coupon->min_order)<div class="text-muted small">min order {{ number_format($coupon->min_order, 2) }}</div>@endif
                    </td>
                    <td>
                        <span class="badge badge-soft-info">{{ $coupon->used_count }}{{ $coupon->usage_limit ? ' / ' . $coupon->usage_limit : '' }} used</span>
                        <div class="text-muted xsmall">{{ $coupon->usages_count }} usage record(s)</div>
                    </td>
                    <td class="text-capitalize">{{ $coupon->applies_to }}</td>
                    <td class="small">
                        @if($coupon->starts_at || $coupon->expires_at)
                            {{ $coupon->starts_at?->format('d M Y') ?? '—' }} → {{ $coupon->expires_at?->format('d M Y') ?? '∞' }}
                            @if($coupon->expires_at && $coupon->expires_at->isPast())<div class="text-danger xsmall">expired</div>@endif
                        @else<span class="text-muted">Always</span>@endif
                    </td>
                    <td><span class="status-badge status-{{ $coupon->is_active ? 'active' : 'inactive' }}">{{ $coupon->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="text-end">
                        <button type="button" class="icon-btn edit-coupon" title="Edit"
                            data-url="{{ route('admin.coupons.update', $coupon) }}"
                            data-coupon='@json($coupon)'
                            data-bs-toggle="modal" data-bs-target="#couponModal">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form method="POST" action="{{ route('admin.coupons.toggle', $coupon) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="icon-btn border-0 bg-transparent" title="{{ $coupon->is_active ? 'Deactivate' : 'Activate' }}">
                                <i class="bi bi-{{ $coupon->is_active ? 'pause-circle' : 'play-circle' }}"></i>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" class="d-inline" onsubmit="return confirm('Delete coupon &quot;{{ $coupon->code }}&quot;?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="icon-btn border-0 bg-transparent text-danger" title="Delete"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-5">
                    <i class="bi bi-ticket-perforated fs-2 d-block mb-2"></i>No coupons found matching your filters.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($coupons->hasPages())
    <div class="card-footer">{{ $coupons->links() }}</div>
    @endif
</div>

{{-- Create / Edit modal --}}
<div class="modal fade" id="couponModal" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <form method="POST" id="couponForm" action="{{ route('admin.coupons.store') }}">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="couponModalTitle">New Coupon</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" id="cf_code" class="form-control text-uppercase" required maxlength="50" placeholder="SAVE20">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Description</label>
                        <input type="text" name="description" id="cf_description" class="form-control" maxlength="1000" placeholder="Optional internal note">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Type <span class="text-danger">*</span></label>
                        <select name="type" id="cf_type" class="form-select" required>
                            <option value="percentage">Percentage (%)</option>
                            <option value="fixed">Fixed Amount</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Value <span class="text-danger">*</span></label>
                        <input type="number" name="value" id="cf_value" class="form-control" step="0.01" min="0" required>
                        <div class="form-text">% for percentage type (max 100), amount otherwise.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Applies To <span class="text-danger">*</span></label>
                        <select name="applies_to" id="cf_applies_to" class="form-select" required>
                            <option value="all">All</option>
                            <option value="candidate">Candidate</option>
                            <option value="employer">Employer</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Max Discount</label>
                        <input type="number" name="max_discount" id="cf_max_discount" class="form-control" step="0.01" min="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Min Order Amount</label>
                        <input type="number" name="min_order" id="cf_min_order" class="form-control" step="0.01" min="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Usage Limit</label>
                        <input type="number" name="usage_limit" id="cf_usage_limit" class="form-control" min="1" placeholder="Unlimited">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Starts At</label>
                        <input type="datetime-local" name="starts_at" id="cf_starts_at" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Expires At</label>
                        <input type="datetime-local" name="expires_at" id="cf_expires_at" class="form-control">
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="cf_is_active" checked>
                            <label class="form-check-label" for="cf_is_active">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="couponSubmit">Create Coupon</button>
            </div>
        </form>
    </div></div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('couponForm');
    const title = document.getElementById('couponModalTitle');
    const submitBtn = document.getElementById('couponSubmit');

    function dtLocal(value) {
        if (!value) return '';
        const d = new Date(value);
        if (isNaN(d)) return '';
        const pad = n => String(n).padStart(2, '0');
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
    }

    window.openCouponModal = function () {
        form.reset();
        form.action = '{{ route('admin.coupons.store') }}';
        form.querySelector('input[name="_method"]')?.remove();
        title.textContent = 'New Coupon';
        submitBtn.textContent = 'Create Coupon';
        document.getElementById('cf_is_active').checked = true;
        document.getElementById('cf_type').value = 'percentage';
        document.getElementById('cf_applies_to').value = 'all';
    };

    document.querySelectorAll('.edit-coupon').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const c = JSON.parse(this.dataset.coupon);
            form.action = this.dataset.url;
            let method = form.querySelector('input[name="_method"]');
            if (!method) {
                method = document.createElement('input');
                method.type = 'hidden'; method.name = '_method';
                form.appendChild(method);
            }
            method.value = 'PUT';
            title.textContent = 'Edit Coupon: ' + c.code;
            submitBtn.textContent = 'Update Coupon';

            document.getElementById('cf_code').value = c.code || '';
            document.getElementById('cf_description').value = c.description || '';
            document.getElementById('cf_type').value = c.type || 'percentage';
            document.getElementById('cf_value').value = c.value ?? '';
            document.getElementById('cf_applies_to').value = c.applies_to || 'all';
            document.getElementById('cf_max_discount').value = c.max_discount ?? '';
            document.getElementById('cf_min_order').value = c.min_order ?? '';
            document.getElementById('cf_usage_limit').value = c.usage_limit ?? '';
            document.getElementById('cf_starts_at').value = dtLocal(c.starts_at);
            document.getElementById('cf_expires_at').value = dtLocal(c.expires_at);
            document.getElementById('cf_is_active').checked = !!c.is_active;
        });
    });
});
</script>
@endpush
