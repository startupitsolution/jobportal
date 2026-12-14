@php
    $link = fn (string $patterns) => request()->routeIs($patterns) ? 'active' : '';
    $empCompany = auth()->user()?->company();
    $newApplicants = $empCompany
        ? cache()->remember('emp_nav_new_apps_' . $empCompany->id, 60, fn () =>
            \App\Models\JobApplication::whereIn('job_id', $empCompany->jobs()->pluck('id'))
                ->where('status', 'applied')->count())
        : 0;
@endphp

<div class="sidebar-section">Overview</div>
<a href="{{ route('employer.dashboard') }}" data-label="Dashboard" class="sidebar-link {{ $link('employer.dashboard') }}">
    <i class="bi bi-speedometer2"></i> <span class="sl">Dashboard</span>
</a>
<a href="{{ route('employer.analytics.index') }}" data-label="Analytics" class="sidebar-link {{ $link('employer.analytics.*') }}">
    <i class="bi bi-bar-chart"></i> <span class="sl">Analytics</span>
</a>

<div class="sidebar-section">Company</div>
<a href="{{ route('employer.company.show') }}" data-label="Company Profile" class="sidebar-link {{ $link('employer.company.show,employer.company.edit,employer.company.update') }}">
    <i class="bi bi-building"></i> <span class="sl">Company Profile</span>
</a>
<a href="{{ route('employer.company.verification') }}" data-label="Verification" class="sidebar-link {{ $link('employer.company.verification*') }}">
    <i class="bi bi-patch-check"></i> <span class="sl">Verification</span>
</a>
<a href="{{ route('employer.team.index') }}" data-label="Team" class="sidebar-link {{ $link('employer.team.*') }}">
    <i class="bi bi-people"></i> <span class="sl">Team</span>
</a>

<div class="sidebar-section">Hiring</div>
<a href="{{ route('employer.jobs.index') }}" data-label="Jobs" class="sidebar-link {{ $link('employer.jobs.*') }}">
    <i class="bi bi-briefcase"></i> <span class="sl">Jobs</span>
</a>
<a href="{{ route('employer.applicants.index') }}" data-label="Applicants" class="sidebar-link {{ $link('employer.applicants.index,employer.applicants.show,employer.applicants.status,employer.applicants.notes,employer.applicants.bulk-status,employer.applicants.resume*') }}">
    <i class="bi bi-person-lines-fill"></i> <span class="sl">Applicants</span>
    @if($newApplicants > 0)<span class="nav-count">{{ $newApplicants > 99 ? '99+' : $newApplicants }}</span>@endif
</a>
<a href="{{ route('employer.applicants.board') }}" data-label="Pipeline Board" class="sidebar-link {{ $link('employer.applicants.board') }}">
    <i class="bi bi-kanban"></i> <span class="sl">Pipeline Board</span>
</a>
<a href="{{ route('employer.interviews.index') }}" data-label="Interviews" class="sidebar-link {{ $link('employer.interviews.*') }}">
    <i class="bi bi-camera-video"></i> <span class="sl">Interviews</span>
</a>
<a href="{{ route('employer.offers.index') }}" data-label="Offers" class="sidebar-link {{ $link('employer.offers.*') }}">
    <i class="bi bi-envelope-check"></i> <span class="sl">Offers</span>
</a>

<div class="sidebar-section">Talent</div>
<a href="{{ route('employer.candidates.index') }}" data-label="Candidate Search" class="sidebar-link {{ $link('employer.candidates.*') }}">
    <i class="bi bi-search"></i> <span class="sl">Candidate Search</span>
</a>
<a href="{{ route('employer.saved-candidates.index') }}" data-label="Saved Candidates" class="sidebar-link {{ $link('employer.saved-candidates.*') }}">
    <i class="bi bi-bookmark"></i> <span class="sl">Saved Candidates</span>
</a>
<a href="{{ route('employer.talent-pools.index') }}" data-label="Talent Pools" class="sidebar-link {{ $link('employer.talent-pools.*') }}">
    <i class="bi bi-collection"></i> <span class="sl">Talent Pools</span>
</a>

<div class="sidebar-section">Account</div>
<a href="{{ route('employer.subscription.index') }}" data-label="Subscription" class="sidebar-link {{ $link('employer.subscription.*') }}">
    <i class="bi bi-credit-card"></i> <span class="sl">Subscription</span>
</a>
<a href="{{ route('employer.invoices.index') }}" data-label="Invoices" class="sidebar-link {{ $link('employer.invoices.*') }}">
    <i class="bi bi-receipt"></i> <span class="sl">Invoices</span>
</a>
<a href="{{ route('employer.settings') }}" data-label="Settings" class="sidebar-link {{ $link('employer.settings*') }}">
    <i class="bi bi-gear"></i> <span class="sl">Settings</span>
</a>
