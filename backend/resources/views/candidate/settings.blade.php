@extends('layouts.dashboard')
@section('title', 'Settings')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'Settings')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Settings</li>
@endsection

@php
    $eventPrefs = $prefs->event_preferences ?? [];
    $channels = ['email_enabled', 'push_enabled', 'sms_enabled'];
    $events = [
        'job_alerts' => 'Job alert emails',
        'application_updates' => 'Application status updates',
        'messages' => 'New messages',
        'system_updates' => 'System updates',
        'marketing' => 'Product updates & tips',
    ];
@endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Settings</h4>
        <p class="text-muted mb-0">Manage your password, notifications and account.</p>
    </div>
</div>

<div class="row g-4">
    {{-- Password --}}
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h6 class="card-title mb-1"><i class="bi bi-key me-2 text-primary"></i>Change Password</h6>
            <p class="text-muted small mb-3">Use a strong password with at least 8 characters.</p>
            <form method="POST" action="{{ route('candidate.settings.password') }}">
                @csrf @method('PUT')
                <div class="mb-3">
                    <label class="form-label">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
                </div>
                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <input type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
                </div>
                <div class="mb-3">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="password_confirmation" class="form-control" required minlength="8" autocomplete="new-password">
                </div>
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Update Password</button>
            </form>
        </div></div>
    </div>

    {{-- Notifications --}}
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h6 class="card-title mb-1"><i class="bi bi-bell me-2 text-primary"></i>Notification Preferences</h6>
            <p class="text-muted small mb-3">Choose how and when you want to be notified.</p>
            <form method="POST" action="{{ route('candidate.settings.notifications') }}">
                @csrf @method('PUT')
                <div class="mb-3">
                    <div class="fw-semibold small text-uppercase text-muted mb-2" style="letter-spacing:.05em">Channels</div>
                    @foreach(['email_enabled' => 'Email notifications', 'push_enabled' => 'Push notifications', 'sms_enabled' => 'SMS notifications'] as $key => $label)
                    @php $checked = in_array($key, $channels) ? ($prefs->$key ?? true) : ($prefs->$key ?? true); @endphp
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="{{ $key }}" id="{{ $key }}" value="1" {{ old($key, $checked) ? 'checked' : '' }}>
                        <label class="form-check-label" for="{{ $key }}">{{ $label }}</label>
                    </div>
                    @endforeach
                </div>
                <div class="mb-3">
                    <div class="fw-semibold small text-uppercase text-muted mb-2" style="letter-spacing:.05em">What to notify me about</div>
                    @foreach($events as $key => $label)
                    @php $checked = $eventPrefs[$key] ?? true; @endphp
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="{{ $key }}" id="ev_{{ $key }}" value="1" {{ old($key, $checked) ? 'checked' : '' }}>
                        <label class="form-check-label" for="ev_{{ $key }}">{{ $label }}</label>
                    </div>
                    @endforeach
                </div>
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Preferences</button>
            </form>
        </div></div>
    </div>

    {{-- Danger zone --}}
    <div class="col-12">
        <div class="card border-danger"><div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h6 class="card-title text-danger mb-1"><i class="bi bi-exclamation-triangle me-2"></i>Danger Zone</h6>
                    <p class="text-muted small mb-0">Permanently delete your account, profile, resumes and applications. This cannot be undone.</p>
                </div>
                <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteAccountModal"><i class="bi bi-trash me-1"></i>Delete Account</button>
            </div>
        </div></div>
    </div>
</div>

{{-- Delete account modal --}}
<div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('candidate.settings.delete-account') }}">
                @csrf @method('DELETE')
                <div class="modal-header border-0"><h5 class="modal-title text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Delete Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <p class="text-muted small">This will permanently delete your account and all associated data. Enter your password to confirm.</p>
                    <input type="password" name="password" class="form-control" placeholder="Enter your password" required autocomplete="current-password">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-danger"><i class="bi bi-trash me-1"></i>Delete My Account</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
