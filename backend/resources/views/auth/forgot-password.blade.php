@extends('layouts.auth')
@section('title', 'Forgot Password')
@section('content')
<h4 class="auth-title">Reset password</h4>
<p class="auth-subtitle">Enter your email and we'll send you a reset link.</p>

<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <div class="mb-4">
        <label class="form-label">Email address</label>
        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
               value="{{ old('email') }}" required autofocus placeholder="you@example.com">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <button type="submit" class="btn btn-primary w-100">Send Reset Link</button>
</form>

<p class="text-center mt-4 mb-0 small">
    <a href="{{ route('login') }}">← Back to sign in</a>
</p>
@endsection
