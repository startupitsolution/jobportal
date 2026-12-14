<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Login') | {{ \App\Models\Setting::get('site_name', 'JobPortal') }}</title>
    <link rel="icon" href="{{ ($fav = \App\Models\Setting::get('site_favicon')) ? asset('storage/' . $fav) : asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <div class="auth-page">
        <div class="auth-visual has-image" style="background-image: url('{{ asset('img/team-meeting-3.jpg') }}');">
            <div class="text-center" style="max-width: 480px">
                @if($heroLogo = \App\Models\Setting::get('site_logo'))
                    <img src="{{ asset('storage/' . $heroLogo) }}" alt="{{ \App\Models\Setting::get('site_name', 'JobPortal') }}" class="mx-auto mb-4" style="max-height:72px;max-width:240px;width:auto">
                @else
                    <span class="logo-badge mx-auto mb-4" style="width:64px;height:64px;font-size:1.8rem">{{ strtoupper(substr(\App\Models\Setting::get('site_name', 'J'), 0, 1)) }}</span>
                @endif
                <h2 class="text-white fw-800 mb-2 type-page-title">{{ \App\Models\Setting::get('site_name', 'JobPortal') }}</h2>
                <p class="mb-4" style="color:rgba(255,255,255,.75)">{{ \App\Models\Setting::get('site_tagline', 'Find your dream job or hire top talent — all in one platform.') }}</p>

                <div class="text-start mb-4">
                    <div class="auth-benefit"><i class="bi bi-patch-check-fill"></i><span>Verified employers &amp; real job listings</span></div>
                    <div class="auth-benefit"><i class="bi bi-pencil-square"></i><span>Free resume builder with pro templates</span></div>
                    <div class="auth-benefit"><i class="bi bi-bell"></i><span>Job alerts &amp; application tracking in one place</span></div>
                </div>

                @php
                    $authStats = \Illuminate\Support\Facades\Cache::remember('auth.panel_stats', 300, function () {
                        return [
                            'jobs' => \App\Models\Job::where('status', 'active')->count(),
                            'companies' => \App\Models\Company::where('status', 'active')->count(),
                            'seekers' => \App\Models\User::where('user_type', 'candidate')->count(),
                        ];
                    });
                @endphp
                <div class="d-flex justify-content-center gap-4 mt-4">
                    <div class="hero-stat"><div class="num">{{ number_format($authStats['jobs']) }}+</div><div class="lbl">Active Jobs</div></div>
                    <div class="hero-stat"><div class="num">{{ number_format($authStats['companies']) }}+</div><div class="lbl">Companies</div></div>
                    <div class="hero-stat"><div class="num">{{ number_format($authStats['seekers']) }}+</div><div class="lbl">Job Seekers</div></div>
                </div>
            </div>
        </div>
        <div class="auth-form-side">
            <div class="auth-card">
                <a href="{{ route('home') }}" class="brand d-inline-flex align-items-center gap-2 mb-4 text-decoration-none">
                    @if($formLogo = \App\Models\Setting::get('site_logo'))
                        <img src="{{ asset('storage/' . $formLogo) }}" alt="{{ \App\Models\Setting::get('site_name', 'JobPortal') }}" style="height:34px;width:auto">
                    @else
                        <span class="logo-badge" style="width:34px;height:34px;font-size:1rem">{{ strtoupper(substr(\App\Models\Setting::get('site_name', 'J'), 0, 1)) }}</span>
                        <span class="fw-800 text-dark">{{ \App\Models\Setting::get('site_name', 'JobPortal') }}</span>
                    @endif
                </a>
                @if(session('success'))<div class="alert alert-success fs-13">{{ session('success') }}</div>@endif
                @if(session('error'))<div class="alert alert-danger fs-13">{{ session('error') }}</div>@endif
                @if($errors->any())
                    <div class="alert alert-danger fs-13"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
                @endif
                @yield('content')
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
