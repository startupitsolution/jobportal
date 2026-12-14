@php
    $link = fn (string $patterns) => request()->routeIs($patterns) ? 'active' : '';
    $newUpdates = cache()->remember('cand_nav_apps_' . auth()->id(), 60, fn () =>
        \App\Models\JobApplication::where('candidate_id', auth()->id())
            ->whereIn('status', ['interview_scheduled', 'offered'])->count());
@endphp

<div class="sidebar-section">Overview</div>
<a href="{{ route('candidate.dashboard') }}" data-label="Dashboard" class="sidebar-link {{ $link('candidate.dashboard') }}">
    <i class="bi bi-speedometer2"></i> <span class="sl">Dashboard</span>
</a>
<a href="{{ route('jobs.index') }}" data-label="Find Jobs" class="sidebar-link">
    <i class="bi bi-search"></i> <span class="sl">Find Jobs</span>
</a>

<div class="sidebar-section">Profile</div>
<a href="{{ route('candidate.profile') }}" data-label="My Profile" class="sidebar-link {{ $link('candidate.profile*') }}">
    <i class="bi bi-person"></i> <span class="sl">My Profile</span>
</a>
<a href="{{ route('candidate.resumes.index') }}" data-label="My Resumes" class="sidebar-link {{ $link('candidate.resumes.*') }}">
    <i class="bi bi-journal-text"></i> <span class="sl">My Resumes</span>
</a>
<a href="{{ route('candidate.resume-builder.index') }}" data-label="Resume Builder" class="sidebar-link {{ $link('candidate.resume-builder.*') }}">
    <i class="bi bi-pencil-square"></i> <span class="sl">Resume Builder</span>
</a>

<div class="sidebar-section">Applications</div>
<a href="{{ route('candidate.applications.index') }}" data-label="My Applications" class="sidebar-link {{ $link('candidate.applications.*') }}">
    <i class="bi bi-file-earmark-text"></i> <span class="sl">My Applications</span>
    @if($newUpdates > 0)<span class="nav-count">{{ $newUpdates > 99 ? '99+' : $newUpdates }}</span>@endif
</a>
<a href="{{ route('candidate.interviews.index') }}" data-label="Interviews" class="sidebar-link {{ $link('candidate.interviews.*') }}">
    <i class="bi bi-camera-video"></i> <span class="sl">Interviews</span>
</a>
<a href="{{ route('candidate.offers.index') }}" data-label="Offers" class="sidebar-link {{ $link('candidate.offers.*') }}">
    <i class="bi bi-envelope-check"></i> <span class="sl">Offers</span>
</a>
<a href="{{ route('candidate.saved-jobs.index') }}" data-label="Saved Jobs" class="sidebar-link {{ $link('candidate.saved-jobs.*') }}">
    <i class="bi bi-heart"></i> <span class="sl">Saved Jobs</span>
</a>
<a href="{{ route('candidate.followed-companies.index') }}" data-label="Followed Companies" class="sidebar-link {{ $link('candidate.followed-companies.*') }}">
    <i class="bi bi-building"></i> <span class="sl">Followed Companies</span>
</a>
<a href="{{ route('candidate.recommended-jobs.index') }}" data-label="Recommended Jobs" class="sidebar-link {{ $link('candidate.recommended-jobs.*') }}">
    <i class="bi bi-stars"></i> <span class="sl">Recommended Jobs</span>
</a>
<a href="{{ route('candidate.job-alerts.index') }}" data-label="Job Alerts" class="sidebar-link {{ $link('candidate.job-alerts.*') }}">
    <i class="bi bi-bell"></i> <span class="sl">Job Alerts</span>
</a>

<div class="sidebar-section">Account</div>
<a href="{{ route('candidate.subscription.index') }}" data-label="Subscription" class="sidebar-link {{ $link('candidate.subscription.*') }}">
    <i class="bi bi-credit-card"></i> <span class="sl">Subscription</span>
</a>
<a href="{{ route('candidate.payments.index') }}" data-label="Payments" class="sidebar-link {{ $link('candidate.payments.*') }}">
    <i class="bi bi-receipt"></i> <span class="sl">Payments</span>
</a>
<a href="{{ route('candidate.settings') }}" data-label="Settings" class="sidebar-link {{ $link('candidate.settings*') }}">
    <i class="bi bi-gear"></i> <span class="sl">Settings</span>
</a>
