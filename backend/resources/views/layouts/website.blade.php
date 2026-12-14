<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', \App\Models\Setting::get('site_tagline', 'Find Your Dream Job')) | {{ \App\Models\Setting::get('site_name', 'JobPortal') }}</title>
    <meta name="description" content="@yield('meta_description', 'Find your dream job on ' . \App\Models\Setting::get('site_name', 'JobPortal') . ' — thousands of jobs from verified employers.')">
    @yield('meta')

    {{-- Canonical --}}
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Open Graph --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ \App\Models\Setting::get('site_name', 'JobPortal') }}">
    <meta property="og:title" content="@yield('title', \App\Models\Setting::get('site_tagline', 'Find Your Dream Job')) | {{ \App\Models\Setting::get('site_name', 'JobPortal') }}">
    <meta property="og:description" content="@yield('meta_description', 'Find your dream job on ' . \App\Models\Setting::get('site_name', 'JobPortal') . ' — thousands of jobs from verified employers.')">
    <meta property="og:url" content="{{ url()->current() }}">
    @php $ogImage = \App\Models\Setting::get('site_logo') ? asset('storage/' . \App\Models\Setting::get('site_logo')) : asset('img/team-meeting-3.jpg'); @endphp
    <meta property="og:image" content="{{ $ogImage }}">

    {{-- Twitter --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', \App\Models\Setting::get('site_name', 'JobPortal'))">
    <meta name="twitter:description" content="@yield('meta_description', 'Find your dream job on ' . \App\Models\Setting::get('site_name', 'JobPortal') . '.')">
    <meta name="twitter:image" content="{{ $ogImage }}">

    {{-- JSON-LD Organization --}}
    @php
        $ldName = \App\Models\Setting::get('site_name', 'JobPortal');
        $ldUrl = url('/');
        $ldLogo = \App\Models\Setting::get('site_logo') ? asset('storage/' . \App\Models\Setting::get('site_logo')) : null;
        $sameAs = collect(['facebook_url', 'twitter_url', 'linkedin_url', 'instagram_url', 'youtube_url'])
            ->map(fn ($k) => \App\Models\Setting::get($k))->filter()->values();
    @endphp
    <script type="application/ld+json">
    {!! json_encode(array_filter([
        '@'.'context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $ldName,
        'url' => $ldUrl,
        'logo' => $ldLogo,
        'sameAs' => $sameAs->isNotEmpty() ? $sameAs->all() : null,
    ]), JSON_UNESCAPED_SLASHES) !!}
    </script>

    <link rel="icon" href="{{ ($fav = \App\Models\Setting::get('site_favicon')) ? asset('storage/' . $fav) : asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    @stack('styles')
    @stack('head')
</head>
<body>
    <a href="#main-content" class="skip-link">Skip to content</a>
    @include('website.partials.header')

    <main id="main-content">
        @yield('content')
    </main>

    @include('website.partials.footer')

    <div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
    @stack('body_end')
</body>
</html>
