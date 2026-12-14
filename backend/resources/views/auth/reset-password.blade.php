@extends('layouts.auth')
@section('title', 'Reset Password')
@section('content')
<h4 class="auth-title">Set new password</h4>
<p class="auth-subtitle">Choose a strong password for your account.</p>

<form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="mb-3">
        <label class="form-label">Email address</label>
        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
               value="{{ old('email', $email) }}" required placeholder="you@example.com">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label class="form-label">New password</label>
        <div class="input-group">
            <input type="password" name="password" id="resetPassword" class="form-control @error('password') is-invalid @enderror" required placeholder="Min 8 characters">
            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('resetPassword', this)" tabindex="-1" aria-label="Show password"><i class="bi bi-eye"></i></button>
        </div>
        @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>
    <div class="mb-4">
        <label class="form-label">Confirm password</label>
        <div class="input-group">
            <input type="password" name="password_confirmation" id="resetPasswordConfirm" class="form-control" required placeholder="Repeat password">
            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('resetPasswordConfirm', this)" tabindex="-1" aria-label="Show password"><i class="bi bi-eye"></i></button>
        </div>
    </div>
    <button type="submit" class="btn btn-primary w-100">Reset Password</button>
</form>

<p class="text-center mt-4 mb-0 small">
    <a href="{{ route('login') }}">← Back to sign in</a>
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
