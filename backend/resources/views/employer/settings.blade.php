@extends('layouts.dashboard')
@section('title', 'Settings')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Settings')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Settings</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 fw-800">Settings</h4>
        <p class="text-muted mb-0">Manage your password and notification preferences.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        {{-- Account info --}}
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-person-badge me-2 text-primary"></i>Account</h6></div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="candidate-avatar sm">
                        @if(auth()->user()->avatar)
                            <img src="{{ asset('storage/'.auth()->user()->avatar) }}" alt="">
                        @else
                            {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="fw-semibold">{{ auth()->user()->name }}</div>
                        <div class="text-muted small">{{ auth()->user()->email }}</div>
                    </div>
                </div>
                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted">Account type</span>
                    <span class="badge bg-primary-subtle text-primary text-capitalize">{{ auth()->user()->user_type ?? 'employer' }}</span>
                </div>
                <div class="d-flex justify-content-between small">
                    <span class="text-muted">Member since</span>
                    <span>{{ auth()->user()->created_at?->format('d M Y') ?? '—' }}</span>
                </div>
            </div>
        </div>

        {{-- Change password --}}
        <div class="card">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-shield-lock me-2 text-primary"></i>Change Password</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route('employer.settings.password') }}">
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Current Password <span class="text-danger">*</span></label>
                        <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required autocomplete="current-password">
                        @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required minlength="8" autocomplete="new-password">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Minimum 8 characters.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" class="form-control" required minlength="8" autocomplete="new-password">
                    </div>
                    <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Update Password</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        {{-- Notification preferences --}}
        <div class="card h-100">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-bell me-2 text-primary"></i>Notification Preferences</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route('employer.settings.notifications') }}">
                    @csrf @method('PUT')
                    @php $eventPrefs = $prefs->event_preferences ?? []; $channels = ['email_enabled', 'push_enabled', 'sms_enabled']; @endphp

                    <div class="text-muted small text-uppercase fw-bold mb-2" style="letter-spacing:.05em">Channels</div>
                    @foreach(['email_enabled' => ['bi-envelope', 'Email notifications'], 'push_enabled' => ['bi-phone', 'Push notifications'], 'sms_enabled' => ['bi-chat-dots', 'SMS notifications']] as $key => [$icon, $label])
                    @php $checked = $prefs->$key ?? true; @endphp
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="{{ $key }}" id="pref_{{ $key }}" {{ old($key, $checked) ? 'checked' : '' }}>
                        <label class="form-check-label" for="pref_{{ $key }}"><i class="bi {{ $icon }} me-1 text-muted"></i>{{ $label }}</label>
                    </div>
                    @endforeach

                    <hr class="my-3">
                    <div class="text-muted small text-uppercase fw-bold mb-2" style="letter-spacing:.05em">Events</div>
                    @foreach([
                        'job_alerts' => ['bi-briefcase', 'Job alert emails'],
                        'application_updates' => ['bi-person-lines-fill', 'Application status updates'],
                        'messages' => ['bi-chat-left-text', 'New messages'],
                        'system_updates' => ['bi-megaphone', 'System updates & announcements'],
                        'marketing' => ['bi-stars', 'Product updates & tips'],
                    ] as $key => [$icon, $label])
                    @php $checked = $eventPrefs[$key] ?? true; @endphp
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="{{ $key }}" id="pref_{{ $key }}" {{ old($key, $checked) ? 'checked' : '' }}>
                        <label class="form-check-label" for="pref_{{ $key }}"><i class="bi {{ $icon }} me-1 text-muted"></i>{{ $label }}</label>
                    </div>
                    @endforeach

                    <button class="btn btn-primary mt-3"><i class="bi bi-check2 me-1"></i>Save Preferences</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
