<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ \App\Models\Setting::get('site_name', 'JobPortal') }}</title>
    <meta http-equiv="refresh" content="3;url={{ route('home') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; background: #F5F6FC; min-height: 100vh; display: flex; align-items: center; }
        .brand-logo { width: 56px; height: 56px; border-radius: 16px; background: linear-gradient(135deg, #2447F5, #7138ED); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 1.6rem; font-weight: 800; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-6">
                <div class="card shadow-sm border-0 text-center p-4 p-md-5">
                    <span class="brand-logo mb-4">{{ strtoupper(substr(\App\Models\Setting::get('site_name', 'J'), 0, 1)) }}</span>
                    <h1 class="h3 fw-800 mb-2">{{ \App\Models\Setting::get('site_name', 'JobPortal') }}</h1>
                    <p class="text-muted mb-4">Find your dream job or hire top talent — all in one platform. Taking you to the homepage…</p>
                    <div class="d-flex gap-2 justify-content-center flex-wrap">
                        <a href="{{ route('home') }}" class="btn btn-primary"><i class="bi bi-house me-1"></i>Go to Homepage</a>
                        <a href="{{ route('jobs.index') }}" class="btn btn-outline-primary">Browse Jobs</a>
                        <a href="{{ route('login') }}" class="btn btn-outline-secondary">Sign In</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
