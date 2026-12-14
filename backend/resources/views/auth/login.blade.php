@extends('layouts.auth')
@section('title', 'Sign In')
@section('content')
<h4 class="auth-title">Welcome back</h4>
<p class="auth-subtitle">Sign in to your {{ config('app.name') }} account</p>

<form method="POST" action="{{ route('login') }}">
    @csrf
    <div class="mb-3">
        <label class="form-label">Email address</label>
        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
               value="{{ old('email') }}" required autofocus placeholder="you@example.com">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label class="form-label d-flex justify-content-between">Password
            <a href="{{ route('password.request') }}" class="text-link small">Forgot?</a>
        </label>
        <div class="input-group">
            <input type="password" name="password" id="loginPassword" class="form-control @error('password') is-invalid @enderror" required placeholder="••••••••">
            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('loginPassword', this)" tabindex="-1" aria-label="Show password"><i class="bi bi-eye"></i></button>
        </div>
        @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>
    <div class="form-check mb-4">
        <input class="form-check-input" type="checkbox" name="remember" id="remember">
        <label class="form-check-label" for="remember">Keep me signed in</label>
    </div>
    <button type="submit" class="btn btn-primary btn-lg w-100">Sign In</button>
</form>

<p class="text-center mt-4 mb-0 text-muted small">
    Don't have an account?
    <a href="{{ route('register') }}" class="fw-semibold">Sign up as Job Seeker</a> or
    <a href="{{ route('register', ['role' => 'employer']) }}" class="fw-semibold">Employer</a>
</p>

<script>
function togglePassword(id, btn) {
    var input = document.getElementById(id);
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
}
</script>
@endsection
