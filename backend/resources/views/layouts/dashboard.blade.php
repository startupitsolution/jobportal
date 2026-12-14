<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ \App\Models\Setting::get('site_name', 'JobPortal') }}</title>
    <link rel="icon" href="{{ ($fav = \App\Models\Setting::get('site_favicon')) ? asset('storage/' . $fav) : asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="bg-page">
    <a href="#main-content" class="skip-link">Skip to content</a>
    <div class="dashboard-layout" id="dashLayout">
        {{-- Sidebar --}}
        <aside class="sidebar" id="appSidebar">
            <a href="{{ route('home') }}" class="sidebar-brand">
                @if($siteLogo = \App\Models\Setting::get('site_logo'))
                    <img src="{{ asset('storage/' . $siteLogo) }}" alt="{{ \App\Models\Setting::get('site_name', 'JobPortal') }}" style="height:30px;max-width:110px;width:auto;object-fit:contain">
                @else
                    <span class="logo-badge">{{ strtoupper(substr(\App\Models\Setting::get('site_name', 'J'), 0, 1)) }}</span>
                @endif
                <span class="sidebar-brand-name">{{ \App\Models\Setting::get('site_name', 'JobPortal') }}</span>
            </a>
            <nav class="sidebar-nav">
                @hasSection('sidebar')
                    @include(trim($__env->yieldContent('sidebar')))
                @endif
            </nav>
            <div class="sidebar-footer">
                <span class="avatar">{{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}</span>
                <div class="min-w-0">
                    <div class="text-white fw-semibold fs-13 text-truncate">{{ auth()->user()->name ?? 'User' }}</div>
                    <div class="fs-12 text-white-50 text-capitalize">{{ auth()->user()->user_type ?? '' }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="ms-auto">
                    @csrf
                    <button type="submit" class="icon-btn border-0 bg-transparent text-white-50" title="Logout">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </aside>
        <div class="sidebar-backdrop d-lg-none" id="sidebarBackdrop" aria-hidden="true"></div>

        {{-- Main --}}
        <div class="main-content">
            <header class="topbar">
                <button class="icon-btn sidebar-toggler" id="sidebarToggle" title="Toggle sidebar" aria-label="Toggle sidebar"><i class="bi bi-list"></i></button>
                <div class="me-auto">
                    <h5 class="mb-0 fw-800 fs-6">@yield('page_title', 'Dashboard')</h5>
                    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">@yield('breadcrumb')</ol></nav>
                </div>
                @php
                    $topSearch = null;
                    if (request()->routeIs('admin.*')) {
                        $topSearch = [route('admin.users.index'), 'Search users…'];
                    } elseif (request()->routeIs('employer.jobs.*')) {
                        $topSearch = [route('employer.jobs.index'), 'Search your jobs…'];
                    } elseif (request()->routeIs('employer.applicants.*')) {
                        $topSearch = [route('employer.applicants.index'), 'Search applicants…'];
                    } elseif (request()->routeIs('employer.*')) {
                        $topSearch = [route('employer.candidates.index'), 'Search candidates…'];
                    }
                @endphp
                @if($topSearch)
                <form action="{{ $topSearch[0] }}" method="GET" class="topbar-search position-relative ms-auto" role="search">
                    <i class="bi bi-search search-icon"></i>
                    <input type="text" name="q" class="form-control" placeholder="{{ $topSearch[1] }}" value="{{ request('q') }}" aria-label="{{ $topSearch[1] }}">
                </form>
                @endif
                <div class="{{ $topSearch ? '' : 'ms-auto ' }}d-flex align-items-center gap-2">
                    @yield('topbar_actions')
                    @auth
                        <a href="{{ route('home') }}" class="icon-btn" target="_blank" title="View Website" aria-label="View Website"><i class="bi bi-globe"></i></a>
                        <button type="button" class="icon-btn" id="fullscreenToggle" title="Fullscreen" aria-label="Fullscreen"><i class="bi bi-arrows-fullscreen"></i></button>
                        <a href="{{ route('messages.index') }}" class="icon-btn" title="Messages" aria-label="Messages"><i class="bi bi-chat-dots"></i></a>
                        <a href="{{ route('notifications.index') }}" class="icon-btn position-relative" title="Notifications" aria-label="Notifications">
                            <i class="bi bi-bell"></i>
                            @if(auth()->user()->unreadNotifications()->count() > 0)<span class="dot"></span>@endif
                        </a>
                        <div class="dropdown">
                            <button class="d-flex align-items-center gap-2 text-decoration-none dropdown-toggle border-0 bg-transparent p-0" type="button"
                                    data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                                <span class="avatar-sm avatar-initials">{{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}</span>
                                <span class="d-none d-md-inline fw-semibold fs-13">{{ Str::limit(auth()->user()->name ?? 'User', 16) }}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ route('home') }}"><i class="bi bi-globe me-2"></i>Visit Website</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @else
                        <a href="{{ route('notifications.index') }}" class="icon-btn position-relative">
                            <i class="bi bi-bell"></i>
                        </a>
                        <a href="{{ route('home') }}" class="icon-btn" title="Visit Website"><i class="bi bi-globe"></i></a>
                    @endauth
                </div>
            </header>

            <div class="p-3 p-lg-4" id="main-content">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </div>
    </div>

    <div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer"></div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var layout = document.getElementById('dashLayout');
        var toggle = document.getElementById('sidebarToggle');

        // Restore collapsed state (desktop only; mobile drawer handled by app.js)
        if (window.innerWidth >= 992 && localStorage.getItem('sidebarCollapsed') === '1') {
            layout.classList.add('collapsed');
        }
        if (toggle) {
            toggle.addEventListener('click', function () {
                if (window.innerWidth >= 992) {
                    layout.classList.toggle('collapsed');
                    localStorage.setItem('sidebarCollapsed', layout.classList.contains('collapsed') ? '1' : '0');
                }
            });
        }
        var fsBtn = document.getElementById('fullscreenToggle');
        if (fsBtn) {
            fsBtn.addEventListener('click', function () {
                if (document.fullscreenElement) { document.exitFullscreen(); }
                else { document.documentElement.requestFullscreen(); }
            });
            document.addEventListener('fullscreenchange', function () {
                fsBtn.querySelector('i').className = document.fullscreenElement ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
            });
        }
    });
    </script>
    @stack('scripts')
</body>
</html>
