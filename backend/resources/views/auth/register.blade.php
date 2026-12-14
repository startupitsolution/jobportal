@extends('layouts.auth')
@section('title', 'Create Account')
@section('content')
<h4 class="auth-title">Create your account</h4>
<p class="auth-subtitle">Join {{ config('app.name') }} — free forever</p>

{{-- Role picker --}}
<div class="role-picker mb-4" id="rolePicker">
    <div class="role-option {{ $role === 'candidate' ? 'active' : '' }}" data-role="candidate" onclick="pickRole('candidate')">
        <div class="role-icon"><i class="bi bi-person"></i></div>
        <div class="role-name">Job Seeker</div>
        <div class="role-desc">Find your dream job</div>
    </div>
    <div class="role-option {{ $role === 'employer' ? 'active' : '' }}" data-role="employer" onclick="pickRole('employer')">
        <div class="role-icon"><i class="bi bi-building"></i></div>
        <div class="role-name">Employer</div>
        <div class="role-desc">Hire top talent</div>
    </div>
</div>

<form method="POST" action="{{ route('register') }}" id="registerForm">
    @csrf
    <input type="hidden" name="role" id="roleInput" value="{{ $role }}">

    <div class="mb-3">
        <label class="form-label">Full name</label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name') }}" required placeholder="Your full name">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3 employer-only {{ $role !== 'employer' ? 'd-none' : '' }}">
        <label class="form-label">Company name</label>
        <input type="text" name="company_name" class="form-control @error('company_name') is-invalid @enderror"
               value="{{ old('company_name') }}" placeholder="Your company">
        @error('company_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="row g-3">
        <div class="col-md-7 mb-3">
            <label class="form-label">Email address</label>
            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email') }}" required placeholder="you@example.com">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-5 mb-3">
            <label class="form-label">Phone <span class="text-muted">(optional)</span></label>
            <input type="tel" name="phone" class="form-control @error('phone') is-invalid @enderror"
                   value="{{ old('phone') }}" placeholder="+91 98765 43210">
            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6 mb-3">
            <label class="form-label">Password</label>
            <div class="input-group">
                <input type="password" name="password" id="regPassword" class="form-control @error('password') is-invalid @enderror" required placeholder="Min 8 characters">
                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('regPassword', this)" tabindex="-1" aria-label="Show password"><i class="bi bi-eye"></i></button>
            </div>
            @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-4">
            <label class="form-label">Confirm password</label>
            <div class="input-group">
                <input type="password" name="password_confirmation" id="regPasswordConfirm" class="form-control" required placeholder="Repeat password">
                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('regPasswordConfirm', this)" tabindex="-1" aria-label="Show password"><i class="bi bi-eye"></i></button>
            </div>
        </div>
    </div>

    <div class="form-check mb-4">
        <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox" name="terms" id="terms" required>
        <label class="form-check-label small" for="terms">
            I agree to the <a href="{{ route('page.show', 'terms-of-service') }}">Terms of Service</a>
            and <a href="{{ route('page.show', 'privacy-policy') }}">Privacy Policy</a>
        </label>
        @error('terms')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <button type="submit" class="btn btn-primary btn-lg w-100">
        Create <span id="roleLabel">{{ $role === 'employer' ? 'Employer' : 'Job Seeker' }}</span> Account
    </button>
</form>

<p class="text-center mt-4 mb-0 text-muted small">
    Already have an account? <a href="{{ route('login') }}" class="fw-semibold">Sign in</a>
</p>

<script>
function togglePassword(id, btn) {
    var input = document.getElementById(id);
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
}

function pickRole(role) {
    document.getElementById('roleInput').value = role;
    document.getElementById('roleLabel').textContent = role === 'employer' ? 'Employer' : 'Job Seeker';
    document.querySelectorAll('.role-option').forEach(function (el) {
        el.classList.toggle('active', el.dataset.role === role);
    });
    document.querySelectorAll('.employer-only').forEach(function (el) { el.classList.toggle('d-none', role !== 'employer'); });
}
</script>
@endsection
