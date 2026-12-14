<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Error') | {{ \App\Models\Setting::get('site_name', 'JobPortal') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <style>
        body { background: var(--page-bg); font-family: 'Inter', system-ui, sans-serif; min-height: 100vh; display: flex; align-items: center; }
        .error-wrap { max-width: 560px; margin: 0 auto; text-align: center; padding: 2rem 1rem; }
        .error-code { font-size: clamp(4rem, 12vw, 7rem); font-weight: 800; background: var(--gradient); -webkit-background-clip: text; background-clip: text; color: transparent; line-height: 1; }
        .error-icon { width: 84px; height: 84px; border-radius: 24px; background: var(--gradient-soft); color: var(--primary); display: inline-flex; align-items: center; justify-content: center; font-size: 2.2rem; margin-bottom: 1.2rem; }
    </style>
</head>
<body>
    <div class="error-wrap">
        <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 mb-4 text-decoration-none">
            <span class="logo-badge">{{ strtoupper(substr(\App\Models\Setting::get('site_name', 'J'), 0, 1)) }}</span>
            <span class="fw-800 fs-5">{{ \App\Models\Setting::get('site_name', 'JobPortal') }}</span>
        </a>
        <div class="error-icon"><i class="bi @yield('icon', 'bi-exclamation-triangle')"></i></div>
        <div class="error-code">@yield('code')</div>
        <h1 class="h3 fw-800 mt-2">@yield('heading')</h1>
        <p class="text-muted mb-4">@yield('message')</p>
        <div class="d-flex gap-2 justify-content-center flex-wrap">
            <a href="{{ route('home') }}" class="btn btn-primary"><i class="bi bi-house me-1"></i>Back to Home</a>
            <a href="{{ route('jobs.index') }}" class="btn btn-outline-primary">Browse Jobs</a>
        </div>
    </div>
</body>
</html>
