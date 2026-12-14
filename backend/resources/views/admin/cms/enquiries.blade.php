@extends('layouts.dashboard')
@section('title', 'Contact Enquiries')
@section('page_title', 'Contact Enquiries')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Enquiries</li>
@endsection

@php
    $statusMeta = [
        'new'     => ['New',     'bg-primary-subtle text-primary border'],
        'read'    => ['Read',    'bg-info-subtle text-info-emphasis border'],
        'replied' => ['Replied', 'bg-success-subtle text-success border'],
        'closed'  => ['Closed',  'bg-secondary-subtle text-secondary border'],
    ];
@endphp

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <div>
            <h6 class="mb-0 fw-bold">Contact Enquiries</h6>
            <small class="text-muted">Messages submitted through the website contact form.</small>
        </div>
        <span class="badge bg-primary-subtle text-primary border">{{ $enquiries->total() }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>From</th>
                    <th>Subject</th>
                    <th>Message</th>
                    <th>Received</th>
                    <th>Status</th>
                    <th class="text-end">Update Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($enquiries as $enquiry)
                @php [$label, $badge] = $statusMeta[$enquiry->status] ?? [$enquiry->status, 'bg-light text-dark border']; @endphp
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $enquiry->name }}</div>
                        <div class="small text-muted">
                            <a href="mailto:{{ $enquiry->email }}">{{ $enquiry->email }}</a>
                            @if($enquiry->phone) · {{ $enquiry->phone }} @endif
                        </div>
                    </td>
                    <td class="fw-semibold">{{ $enquiry->subject }}</td>
                    <td class="small text-muted" style="max-width:260px">{{ Str::limit($enquiry->message, 80) }}</td>
                    <td class="small text-muted">{{ $enquiry->created_at?->format('d M Y, h:i A') }}</td>
                    <td><span class="badge {{ $badge }}">{{ $label }}</span></td>
                    <td class="text-end">
                        <div class="d-flex gap-2 justify-content-end align-items-center">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal"
                                    data-bs-target="#enquiryModal{{ $enquiry->id }}" title="View message">
                                <i class="bi bi-eye"></i>
                            </button>
                            <form method="POST" action="{{ route('admin.cms.enquiries.status', $enquiry) }}" class="d-flex gap-1">
                                @csrf
                                <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                                    @foreach($statusMeta as $val => [$text])
                                        <option value="{{ $val }}" {{ $enquiry->status === $val ? 'selected' : '' }}>{{ $text }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </div>
                    </td>
                </tr>

                {{-- View modal --}}
                <div class="modal fade" id="enquiryModal{{ $enquiry->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">{{ $enquiry->subject }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-4"><strong>Name:</strong><br>{{ $enquiry->name }}</div>
                                    <div class="col-md-4"><strong>Email:</strong><br><a href="mailto:{{ $enquiry->email }}">{{ $enquiry->email }}</a></div>
                                    <div class="col-md-4"><strong>Phone:</strong><br>{{ $enquiry->phone ?: '—' }}</div>
                                </div>
                                <hr>
                                <p class="text-muted small mb-1">Received {{ $enquiry->created_at?->format('d M Y, h:i A') }} · Status: {{ $label }}</p>
                                <div class="border rounded p-3 bg-light" style="white-space:pre-wrap">{{ $enquiry->message }}</div>
                            </div>
                            <div class="modal-footer">
                                <a href="mailto:{{ $enquiry->email }}?subject=Re: {{ urlencode($enquiry->subject) }}" class="btn btn-primary">
                                    <i class="bi bi-reply me-1"></i>Reply by Email
                                </a>
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-5">
                        <i class="bi bi-envelope fs-1 d-block mb-2"></i>
                        No enquiries yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($enquiries->hasPages())
    <div class="card-footer">{{ $enquiries->links() }}</div>
    @endif
</div>
@endsection
