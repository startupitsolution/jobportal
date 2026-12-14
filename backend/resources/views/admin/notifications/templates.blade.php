@extends('layouts.dashboard')
@section('title', 'Notification Templates')
@section('page_title', 'Notification Templates')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('admin.notifications.index') }}">Notifications</a></li>
<li class="breadcrumb-item active">Templates</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Notification Templates</h4>
        <p class="text-muted mb-0">Reusable templates used when the system sends notifications. Use <code>{variable}</code> placeholders in subject/body.</p>
    </div>
    <a href="{{ route('admin.notifications.create') }}" class="btn btn-primary"><i class="bi bi-megaphone me-1"></i>Broadcast</a>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h6 class="mb-0">New Template</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.notification-templates.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Key <span class="text-danger">*</span></label>
                        <input type="text" name="key" class="form-control" maxlength="80" value="{{ old('key') }}" required placeholder="e.g. job_application_received" pattern="[a-z0-9_\-]+">
                        <div class="form-text">Unique identifier (lowercase, underscores).</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" maxlength="100" value="{{ old('name') }}" required placeholder="e.g. Application Received">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Channel <span class="text-danger">*</span></label>
                        <select name="channel" class="form-select" required>
                            @foreach(['database' => 'In-app (database)', 'email' => 'Email', 'push' => 'Push', 'sms' => 'SMS'] as $val => $label)
                            <option value="{{ $val }}" {{ old('channel') === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subject</label>
                        <input type="text" name="subject" class="form-control" maxlength="200" value="{{ old('subject') }}" placeholder="Optional subject line">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Body <span class="text-danger">*</span></label>
                        <textarea name="body" class="form-control" rows="5" maxlength="5000" required placeholder="Use {placeholders} for dynamic values…">{{ old('body') }}</textarea>
                    </div>
                    <button class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Create Template</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Template</th>
                            <th>Channel</th>
                            <th>Status</th>
                            <th style="width:90px">Edit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($templates as $t)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $t->name }}</div>
                                <div class="text-muted xsmall"><code>{{ $t->key }}</code></div>
                                @if($t->subject)<div class="text-muted small text-truncate" style="max-width:260px">{{ $t->subject }}</div>@endif
                            </td>
                            <td><span class="badge badge-soft-info">{{ ucfirst($t->channel) }}</span></td>
                            <td>
                                @if($t->is_active)
                                    <span class="badge badge-soft-success">Active</span>
                                @else
                                    <span class="badge badge-soft-secondary">Inactive</span>
                                @endif
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#edit-{{ $t->id }}"><i class="bi bi-pencil"></i></button>
                            </td>
                        </tr>
                        <tr class="collapse" id="edit-{{ $t->id }}">
                            <td colspan="4" class="bg-light">
                                <form method="POST" action="{{ route('admin.notification-templates.update', $t) }}" class="row g-3 p-2">
                                    @csrf @method('PUT')
                                    <div class="col-md-6">
                                        <label class="form-label">Name</label>
                                        <input type="text" name="name" class="form-control" maxlength="100" value="{{ old('name', $t->name) }}" required>
                                    </div>
                                    <div class="col-md-6 d-flex align-items-end">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="is_active" id="active-{{ $t->id }}" value="1" {{ $t->is_active ? 'checked' : '' }}>
                                            <label class="form-check-label" for="active-{{ $t->id }}">Active</label>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Subject</label>
                                        <input type="text" name="subject" class="form-control" maxlength="200" value="{{ old('subject', $t->subject) }}">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Body</label>
                                        <textarea name="body" class="form-control" rows="4" maxlength="5000" required>{{ old('body', $t->body) }}</textarea>
                                        <div class="form-text">Key and channel cannot be changed after creation.</div>
                                    </div>
                                    <div class="col-12">
                                        <button class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Save Template</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4">
                            <div class="empty-state">
                                <i class="bi bi-file-earmark-code"></i>
                                <div>No templates yet. Create one to standardize notifications.</div>
                            </div>
                        </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
