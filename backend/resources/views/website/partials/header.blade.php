@php
    $siteName = \App\Models\Setting::get('site_name', 'JobPortal');
    $siteLogo = \App\Models\Setting::get('site_logo');
    $logoUrl = $siteLogo ? asset('storage/' . $siteLogo) : null;

    // Dynamic nav data (cached — cheap lookups)
    $navCategories = \Illuminate\Support\Facades\Cache::remember('nav.job_categories', 300, function () {
        return \App\Models\JobCategory::where('is_active', true)->orderBy('sort_order')->limit(6)->get(['name', 'slug']);
    });
    $featuredCompany = \Illuminate\Support\Facades\Cache::remember('nav.featured_company', 300, function () {
        return \App\Models\Company::where('status', 'active')->where('is_featured', true)
            ->orderByDesc('reviews_count')->orderBy('name')->first(['slug', 'name']);
    });
    $unreadCount = 0;
    if (auth()->check()) {
        $unreadCount = \Illuminate\Support\Facades\Cache::remember('nav.unread.' . auth()->id(), 60, function () {
            return auth()->user()->unreadNotifications()->count();
        });
    }
@endphp

<header class="site-header nk-header">
    <nav class="navbar navbar-expand-lg container" aria-label="Main navigation">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $siteName }}" class="site-logo">
            @else
                <span class="logo-badge" aria-hidden="true">{{ strtoupper(substr($siteName, 0, 1)) }}</span>
            @endif
            <span class="fw-800 fs-5 d-none d-sm-inline brand-name">{{ $siteName }}</span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <i class="bi bi-list fs-3"></i>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link nk-nav-link nk-nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a></li>

                {{-- Jobs mega menu --}}
                <li class="nav-item dropdown">
                    <button class="nav-link nk-nav-link nk-nav-link dropdown-toggle border-0 bg-transparent {{ request()->routeIs('jobs.*') ? 'active' : '' }}" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Jobs
                    </button>
                    <div class="dropdown-menu mega-menu dropdown-menu-start">
                        <div class="row g-0">
                            <div class="col-lg-6 mega-col">
                                <div class="mega-title">Popular Categories</div>
                                @foreach($navCategories as $cat)
                                    <a class="mega-link" href="{{ route('jobs.by-category', $cat->slug) }}">
                                        <i class="bi bi-briefcase"></i><span>{{ $cat->name }}</span>
                                    </a>
                                @endforeach
                                @if($navCategories->isEmpty())
                                    <a class="mega-link" href="{{ route('jobs.index') }}"><i class="bi bi-grid"></i><span>All Jobs</span></a>
                                @endif
                            </div>
                            <div class="col-lg-6 mega-col">
                                <div class="mega-title">Browse Jobs</div>
                                <a class="mega-link" href="{{ route('jobs.index') }}"><i class="bi bi-search"></i><span>All Jobs<small>Search every open position</small></span></a>
                                <a class="mega-link" href="{{ route('jobs.remote') }}"><i class="bi bi-house"></i><span>Remote Jobs<small>Work from anywhere</small></span></a>
                                <a class="mega-link" href="{{ route('jobs.fresher') }}"><i class="bi bi-stars"></i><span>Fresher Jobs<small>Entry-level openings</small></span></a>
                                <a class="mega-link" href="{{ route('jobs.internships') }}"><i class="bi bi-mortarboard"></i><span>Internship Jobs<small>Learn while you earn</small></span></a>
                                <a class="mega-link" href="{{ route('jobs.featured') }}"><i class="bi bi-star-fill"></i><span>Featured Jobs<small>Hand-picked opportunities</small></span></a>
                                <a class="mega-link" href="{{ route('jobs.high-salary') }}"><i class="bi bi-cash-coin"></i><span>High Salary Jobs<small>Top-paying roles</small></span></a>
                            </div>
                        </div>
                        <div class="border-top mt-2 pt-2 px-2">
                            <a class="mega-link d-inline-flex" href="{{ route('jobs.index') }}"><i class="bi bi-grid-3x3-gap"></i><span>Browse all job categories</span></a>
                        </div>
                    </div>
                </li>

                {{-- Companies mega menu --}}
                <li class="nav-item dropdown">
                    <button class="nav-link nk-nav-link nk-nav-link dropdown-toggle border-0 bg-transparent {{ request()->routeIs('companies.*') ? 'active' : '' }}" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Companies
                    </button>
                    <div class="dropdown-menu mega-menu dropdown-menu-start" style="width: 380px;">
                        <div class="mega-col">
                            <div class="mega-title">Explore Companies</div>
                            <a class="mega-link" href="{{ route('companies.index') }}"><i class="bi bi-building"></i><span>All Companies<small>Browse every employer</small></span></a>
                            <a class="mega-link" href="{{ route('companies.index', ['verified' => 1]) }}"><i class="bi bi-patch-check-fill"></i><span>Verified Companies<small>Trusted &amp; screened employers</small></span></a>
                            <a class="mega-link" href="{{ route('companies.index') }}"><i class="bi bi-trophy"></i><span>Top Companies<small>Most hired &amp; reviewed</small></span></a>
                            @if($featuredCompany)
                                <a class="mega-link" href="{{ route('companies.reviews', $featuredCompany->slug) }}"><i class="bi bi-star-half"></i><span>Company Reviews<small>{{ $featuredCompany->name }}</small></span></a>
                            @endif
                            <a class="mega-link" href="{{ route('register', ['role' => 'employer']) }}"><i class="bi bi-plus-circle"></i><span>List Your Company<small>Reach top talent</small></span></a>
                        </div>
                    </div>
                </li>

                <li class="nav-item"><a class="nav-link nk-nav-link nk-nav-link {{ request()->routeIs('candidates.*') ? 'active' : '' }}" href="{{ route('candidates.index') }}">Candidates</a></li>

                {{-- Services --}}
                <li class="nav-item dropdown">
                    <button class="nav-link nk-nav-link nk-nav-link dropdown-toggle border-0 bg-transparent {{ request()->routeIs('resume-builder', 'pricing') ? 'active' : '' }}" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Services
                    </button>
                    <div class="dropdown-menu dropdown-menu-start" style="min-width: 240px;">
                        <a class="dropdown-item" href="{{ route('resume-builder') }}"><i class="bi bi-pencil-square me-2 text-primary"></i>Resume Builder</a>
                        <a class="dropdown-item" href="{{ route('pricing') }}"><i class="bi bi-credit-card me-2 text-primary"></i>Pricing</a>
                    </div>
                </li>

                {{-- Resources --}}
                <li class="nav-item dropdown">
                    <button class="nav-link nk-nav-link nk-nav-link dropdown-toggle border-0 bg-transparent {{ request()->routeIs('blogs.*', 'career-resources', 'interview-prep', 'salary-guide', 'help', 'faqs') ? 'active' : '' }}" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Resources
                    </button>
                    <div class="dropdown-menu dropdown-menu-start" style="min-width: 250px;">
                        <a class="dropdown-item" href="{{ route('blogs.index') }}"><i class="bi bi-journal-text me-2 text-primary"></i>Career Blog</a>
                        <a class="dropdown-item" href="{{ route('career-resources') }}"><i class="bi bi-book me-2 text-primary"></i>Career Resources</a>
                        <a class="dropdown-item" href="{{ route('interview-prep') }}"><i class="bi bi-camera-video me-2 text-primary"></i>Interview Prep</a>
                        <a class="dropdown-item" href="{{ route('salary-guide') }}"><i class="bi bi-graph-up-arrow me-2 text-primary"></i>Salary Guide</a>
                        <hr class="dropdown-divider">
                        <a class="dropdown-item" href="{{ route('help') }}"><i class="bi bi-question-circle me-2 text-primary"></i>Help Center</a>
                        <a class="dropdown-item" href="{{ route('faqs') }}"><i class="bi bi-chat-left-text me-2 text-primary"></i>FAQs</a>
                    </div>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2 ms-lg-3 mt-3 mt-lg-0 header-actions">
                @auth
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : (auth()->user()->isEmployer() ? route('employer.dashboard') : route('candidate.dashboard')) }}"
                       class="btn btn-outline-primary btn-sm d-none d-md-inline-block">
                        <i class="bi bi-speedometer2 me-1"></i>Dashboard
                    </a>
                    @if(auth()->user()->isEmployer())
                        <a href="{{ route('employer.jobs.create') }}" class="btn btn-primary btn-sm d-none d-md-inline-block"><i class="bi bi-plus-lg me-1"></i>Post a Job</a>
                    @endif
                    <a href="{{ route('messages.index') }}" class="icon-btn d-none d-sm-inline-flex" title="Messages" aria-label="Messages">
                        <i class="bi bi-chat-dots"></i>
                    </a>
                    <a href="{{ route('notifications.index') }}" class="icon-btn position-relative" title="Notifications" aria-label="Notifications">
                        <i class="bi bi-bell"></i>
                        @if($unreadCount > 0)<span class="dot"></span><span class="visually-hidden">{{ $unreadCount }} unread</span>@endif
                    </a>
                    <div class="dropdown">
                        <button class="d-flex align-items-center gap-2 text-decoration-none dropdown-toggle border-0 bg-transparent p-0" type="button"
                                data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                            <span class="avatar-sm avatar-initials">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                            <span class="d-none d-md-inline fw-semibold fs-13">{{ Str::limit(auth()->user()->name, 16) }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><h6 class="dropdown-header text-muted">{{ $siteName }}</h6></li>
                            <li><a class="dropdown-item" href="{{ route('home') }}"><i class="bi bi-house me-2"></i>Website</a></li>
                            <li><hr class="dropdown-divider"></li>
                            @if(auth()->user()->isAdmin())
                                <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Admin Panel</a></li>
                                <li><a class="dropdown-item" href="{{ route('admin.settings.index') }}"><i class="bi bi-gear me-2"></i>Settings</a></li>
                            @elseif(auth()->user()->isEmployer())
                                <li><a class="dropdown-item" href="{{ route('employer.dashboard') }}"><i class="bi bi-briefcase me-2"></i>Employer Dashboard</a></li>
                                <li><a class="dropdown-item" href="{{ route('employer.settings') }}"><i class="bi bi-gear me-2"></i>Settings</a></li>
                            @else
                                <li><a class="dropdown-item" href="{{ route('candidate.dashboard') }}"><i class="bi bi-grid me-2"></i>My Dashboard</a></li>
                                <li><a class="dropdown-item" href="{{ route('candidate.profile') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
                                <li><a class="dropdown-item" href="{{ route('candidate.settings') }}"><i class="bi bi-gear me-2"></i>Settings</a></li>
                            @endif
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
                    <a href="{{ route('login') }}" class="btn-login d-none d-sm-inline-block">Login</a>
                    <a href="{{ route('register') }}" class="btn-register">Register</a>
                    <a href="{{ route('register', ['role' => 'employer']) }}" class="btn btn-soft btn-sm d-none d-md-inline-block"><i class="bi bi-briefcase me-1"></i>For Employers</a>
                    <a href="{{ route('register', ['role' => 'employer']) }}" class="btn btn-gradient btn-sm d-none d-lg-inline-block"><i class="bi bi-plus-lg me-1"></i>Post a Job</a>
                @endauth
            </div>
        </div>
    </nav>
</header>
