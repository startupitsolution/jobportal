@extends('layouts.dashboard')
@section('title', 'Design System')
@section('page_title', 'UI Component Reference')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Design System</li>
@endsection

@section('content')
<div class="mb-4">
    <h4 class="mb-1">Component Reference</h4>
    <p class="text-muted mb-0">Internal design-system inventory for development &amp; QA. Not linked publicly.</p>
</div>

{{-- Buttons --}}
<div class="card mb-4"><div class="card-body">
    <h6 class="card-title mb-3">Buttons</h6>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <button class="btn btn-primary">Primary</button>
        <button class="btn btn-secondary">Secondary</button>
        <button class="btn btn-success">Success</button>
        <button class="btn btn-danger">Danger</button>
        <button class="btn btn-warning">Warning</button>
        <button class="btn btn-info">Info</button>
        <button class="btn btn-outline-primary">Outline Primary</button>
        <button class="btn btn-outline-secondary">Outline Secondary</button>
        <button class="btn btn-soft">Soft</button>
        <button class="btn btn-primary btn-sm">Small</button>
        <button class="btn btn-primary btn-lg">Large</button>
        <button class="btn btn-primary" disabled>Disabled</button>
        <button class="btn btn-primary"><span class="spinner-border spinner-border-sm me-1"></span>Loading</button>
    </div>
</div></div>

{{-- Badges / status --}}
<div class="card mb-4"><div class="card-body">
    <h6 class="card-title mb-3">Status Badges</h6>
    <div class="d-flex gap-2 flex-wrap">
        @foreach(['applied','in_review','shortlisted','interview_scheduled','offered','hired','rejected','withdrawn','active','pending','paid','failed','verified','published','paused'] as $s)
            <span class="status-badge status-{{ $s }}">{{ str_replace('_',' ',$s) }}</span>
        @endforeach
    </div>
</div></div>

{{-- Forms --}}
<div class="card mb-4"><div class="card-body">
    <h6 class="card-title mb-3">Form Controls</h6>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Text input</label><input type="text" class="form-control" placeholder="Placeholder"></div>
        <div class="col-md-4"><label class="form-label">Select</label><select class="form-select"><option>Option A</option><option>Option B</option></select></div>
        <div class="col-md-4"><label class="form-label">Date</label><input type="date" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Textarea</label><textarea class="form-control" rows="2"></textarea></div>
        <div class="col-md-4"><label class="form-label">File upload</label><input type="file" class="form-control"></div>
        <div class="col-md-4 d-flex align-items-end gap-3">
            <div class="form-check"><input class="form-check-input" type="checkbox" id="c1" checked><label class="form-check-label" for="c1">Checkbox</label></div>
            <div class="form-check"><input class="form-check-input" type="radio" name="r" id="r1" checked><label class="form-check-label" for="r1">Radio</label></div>
        </div>
    </div>
</div></div>

{{-- Cards / KPI --}}
<div class="card mb-4"><div class="card-body">
    <h6 class="card-title mb-3">Cards &amp; KPI</h6>
    <div class="row g-3">
        <div class="col-md-3"><div class="kpi-card"><div class="kpi-icon kpi-purple"><i class="bi bi-people"></i></div><div><div class="kpi-value">1,248</div><div class="kpi-label">Total Users</div></div></div></div>
        <div class="col-md-3"><div class="kpi-card"><div class="kpi-icon kpi-blue"><i class="bi bi-briefcase"></i></div><div><div class="kpi-value">342</div><div class="kpi-label">Active Jobs</div></div></div></div>
        <div class="col-md-3"><div class="kpi-card"><div class="kpi-icon kpi-teal"><i class="bi bi-cash"></i></div><div><div class="kpi-value">₹4.2L</div><div class="kpi-label">Revenue</div></div></div></div>
        <div class="col-md-3"><div class="soft-card"><div class="fw-bold">Soft Card</div><div class="text-muted small">Bordered content card</div></div></div>
    </div>
</div></div>

{{-- Table --}}
<div class="card mb-4"><div class="card-body">
    <h6 class="card-title mb-3">Table</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Name</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
                <tr><td>Priya Sharma</td><td>Candidate</td><td><span class="status-badge status-active">Active</span></td><td class="text-end"><button class="btn btn-sm btn-outline-primary">View</button> <button class="btn btn-sm btn-outline-danger">Delete</button></td></tr>
                <tr><td>Rahul Verma</td><td>Employer</td><td><span class="status-badge status-pending">Pending</span></td><td class="text-end"><button class="btn btn-sm btn-outline-primary">View</button> <button class="btn btn-sm btn-outline-success">Approve</button></td></tr>
            </tbody>
        </table>
    </div>
</div></div>

{{-- Alerts / progress / misc --}}
<div class="row g-4">
    <div class="col-md-6"><div class="card h-100"><div class="card-body">
        <h6 class="card-title mb-3">Alerts &amp; Progress</h6>
        <div class="alert alert-success py-2"><i class="bi bi-check-circle me-1"></i>Success message</div>
        <div class="alert alert-warning py-2"><i class="bi bi-exclamation-triangle me-1"></i>Warning message</div>
        <div class="alert alert-danger py-2"><i class="bi bi-x-circle me-1"></i>Error message</div>
        <div class="progress mb-2" style="height:8px"><div class="progress-bar" style="width:65%"></div></div>
        <div class="d-flex gap-2"><div class="spinner-border spinner-border-sm text-primary"></div><span class="text-muted small">Loading state</span></div>
    </div></div></div>
    <div class="col-md-6"><div class="card h-100"><div class="card-body">
        <h6 class="card-title mb-3">Empty &amp; Dropdowns</h6>
        <div class="empty-state"><i class="bi bi-inbox display-4 text-muted"></i><p class="mt-2 mb-0 text-muted">No records found.</p></div>
        <div class="dropdown mt-3">
            <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">Actions</button>
            <ul class="dropdown-menu">
                <li><button type="button" class="dropdown-item" disabled>View</button></li>
                <li><button type="button" class="dropdown-item" disabled>Edit</button></li>
                <li><hr class="dropdown-divider"></li>
                <li><button type="button" class="dropdown-item text-danger" disabled>Delete</button></li>
            </ul>
        </div>
        <button class="btn btn-primary mt-3" data-bs-toggle="modal" data-bs-target="#dsModal">Open Modal</button>
    </div></div></div>
</div>

<div class="modal fade" id="dsModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Sample Modal</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">Modal body content.</div>
    <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-primary">Confirm</button></div>
</div></div></div>
@endsection
