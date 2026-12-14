@php
    $navBadges = cache()->remember('admin_nav_badges', 60, function () {
        return [
            'jobs' => \App\Models\Job::where('status', 'pending')->count(),
            'tickets' => \App\Models\SupportTicket::whereIn('status', ['open', 'in_progress'])->count(),
            'enquiries' => \App\Models\ContactEnquiry::where('status', 'new')->count(),
        ];
    });
    $link = fn (string $patterns) => request()->routeIs($patterns) ? 'active' : '';
@endphp

<div class="sidebar-section">Overview</div>
<a href="{{ route('admin.dashboard') }}" data-label="Dashboard" class="sidebar-link {{ $link('admin.dashboard') }}">
    <i class="bi bi-speedometer2"></i> <span class="sl">Dashboard</span>
</a>

<div class="sidebar-section">Recruitment</div>
<a href="{{ route('admin.users.index') }}" data-label="Users" class="sidebar-link {{ $link('admin.users.*') }}">
    <i class="bi bi-people"></i> <span class="sl">Users</span>
</a>
<a href="{{ route('admin.employers.index') }}" data-label="Employers" class="sidebar-link {{ $link('admin.employers.*') }}">
    <i class="bi bi-person-badge"></i> <span class="sl">Employers</span>
</a>
<a href="{{ route('admin.companies.index') }}" data-label="Companies" class="sidebar-link {{ $link('admin.companies.*') }}">
    <i class="bi bi-building"></i> <span class="sl">Companies</span>
</a>
<a href="{{ route('admin.jobs.index') }}" data-label="Jobs" class="sidebar-link {{ $link('admin.jobs.*') }}">
    <i class="bi bi-briefcase"></i> <span class="sl">Jobs</span>
    @if($navBadges['jobs'] > 0)<span class="nav-count">{{ $navBadges['jobs'] }}</span>@endif
</a>
<a class="sidebar-link {{ $link('admin.applications.*,admin.interviews.*,admin.offers.*') }}" data-label="Applications"
   data-bs-toggle="collapse" href="#sub-apps" role="button" aria-expanded="{{ request()->routeIs('admin.applications.*,admin.interviews.*,admin.offers.*') ? 'true' : 'false' }}">
    <i class="bi bi-file-earmark-text"></i> <span class="sl">Applications</span>
    <i class="bi bi-chevron-right arrow"></i>
</a>
<div class="collapse sidebar-submenu {{ request()->routeIs('admin.applications.*,admin.interviews.*,admin.offers.*') ? 'show' : '' }}" id="sub-apps">
    <a href="{{ route('admin.applications.index') }}" class="sidebar-link {{ $link('admin.applications.*') }}"><span class="sl">All Applications</span></a>
    <a href="{{ route('admin.interviews.index') }}" class="sidebar-link {{ $link('admin.interviews.*') }}"><span class="sl">Interviews</span></a>
    <a href="{{ route('admin.offers.index') }}" class="sidebar-link {{ $link('admin.offers.*') }}"><span class="sl">Offers</span></a>
</div>
<a class="sidebar-link {{ $link('admin.master-data.*') }}" data-label="Master Data"
   data-bs-toggle="collapse" href="#sub-master" role="button" aria-expanded="{{ request()->routeIs('admin.master-data.*') ? 'true' : 'false' }}">
    <i class="bi bi-database"></i> <span class="sl">Master Data</span>
    <i class="bi bi-chevron-right arrow"></i>
</a>
<div class="collapse sidebar-submenu {{ request()->routeIs('admin.master-data.*') ? 'show' : '' }}" id="sub-master">
    <a href="{{ route('admin.master-data.index', 'categories') }}" class="sidebar-link"><span class="sl">Job Categories</span></a>
    <a href="{{ route('admin.master-data.index', 'subcategories') }}" class="sidebar-link"><span class="sl">Subcategories</span></a>
    <a href="{{ route('admin.master-data.index', 'industries') }}" class="sidebar-link"><span class="sl">Industries</span></a>
    <a href="{{ route('admin.master-data.index', 'skills') }}" class="sidebar-link"><span class="sl">Skills</span></a>
    <a href="{{ route('admin.master-data.index', 'job-types') }}" class="sidebar-link"><span class="sl">Job Types</span></a>
    <a href="{{ route('admin.master-data.index', 'work-modes') }}" class="sidebar-link"><span class="sl">Work Modes</span></a>
    <a href="{{ route('admin.master-data.index', 'qualifications') }}" class="sidebar-link"><span class="sl">Qualifications</span></a>
    <a href="{{ route('admin.master-data.index', 'experience-levels') }}" class="sidebar-link"><span class="sl">Experience Levels</span></a>
    <a href="{{ route('admin.master-data.index', 'departments') }}" class="sidebar-link"><span class="sl">Departments</span></a>
    <a href="{{ route('admin.master-data.index', 'designations') }}" class="sidebar-link"><span class="sl">Designations</span></a>
    <a href="{{ route('admin.master-data.index', 'countries') }}" class="sidebar-link"><span class="sl">Countries</span></a>
    <a href="{{ route('admin.master-data.index', 'states') }}" class="sidebar-link"><span class="sl">States</span></a>
    <a href="{{ route('admin.master-data.index', 'cities') }}" class="sidebar-link"><span class="sl">Cities</span></a>
</div>

<div class="sidebar-section">Resumes</div>
<a href="{{ route('admin.resumes.index') }}" data-label="Resumes" class="sidebar-link {{ $link('admin.resumes.*') }}">
    <i class="bi bi-journal-text"></i> <span class="sl">Resumes</span>
</a>
<a href="{{ route('admin.resume-templates.index') }}" data-label="Templates" class="sidebar-link {{ $link('admin.resume-templates.*') }}">
    <i class="bi bi-layout-text-window"></i> <span class="sl">Templates</span>
</a>
<a href="{{ route('admin.resume-settings') }}" data-label="Resume Settings" class="sidebar-link {{ $link('admin.resume-settings') }}">
    <i class="bi bi-gear"></i> <span class="sl">Resume Settings</span>
</a>

<div class="sidebar-section">Finance</div>
<a href="{{ route('admin.plans.index') }}" data-label="Plans" class="sidebar-link {{ $link('admin.plans.*') }}">
    <i class="bi bi-layers"></i> <span class="sl">Plans</span>
</a>
<a href="{{ route('admin.subscriptions.index') }}" data-label="Subscriptions" class="sidebar-link {{ $link('admin.subscriptions.*') }}">
    <i class="bi bi-arrow-repeat"></i> <span class="sl">Subscriptions</span>
</a>
<a href="{{ route('admin.coupons.index') }}" data-label="Coupons" class="sidebar-link {{ $link('admin.coupons.*') }}">
    <i class="bi bi-ticket-perforated"></i> <span class="sl">Coupons</span>
</a>
<a href="{{ route('admin.payments.index') }}" data-label="Payments" class="sidebar-link {{ $link('admin.payments.*') }}">
    <i class="bi bi-credit-card"></i> <span class="sl">Payments</span>
</a>
<a href="{{ route('admin.refunds.index') }}" data-label="Refunds" class="sidebar-link {{ $link('admin.refunds.*') }}">
    <i class="bi bi-arrow-counterclockwise"></i> <span class="sl">Refunds</span>
</a>
<a href="{{ route('admin.invoices.index') }}" data-label="Invoices" class="sidebar-link {{ $link('admin.invoices.*') }}">
    <i class="bi bi-receipt"></i> <span class="sl">Invoices</span>
</a>
<a href="{{ route('admin.revenue.index') }}" data-label="Revenue" class="sidebar-link {{ $link('admin.revenue.*') }}">
    <i class="bi bi-graph-up-arrow"></i> <span class="sl">Revenue</span>
</a>

<div class="sidebar-section">Website CMS</div>
<a href="{{ route('admin.cms.homepage-sections') }}" data-label="Homepage Sections" class="sidebar-link {{ $link('admin.cms.homepage-sections,admin.cms.sections.*') }}">
    <i class="bi bi-layout-three-columns"></i> <span class="sl">Homepage Sections</span>
</a>
<a href="{{ route('admin.cms.banners.index') }}" data-label="Banners" class="sidebar-link {{ $link('admin.cms.banners.*') }}">
    <i class="bi bi-images"></i> <span class="sl">Banners</span>
</a>
<a href="{{ route('admin.cms.pages.index') }}" data-label="Pages" class="sidebar-link {{ $link('admin.cms.pages.*') }}">
    <i class="bi bi-file-earmark"></i> <span class="sl">Pages</span>
</a>
<a href="{{ route('admin.cms.blogs.index') }}" data-label="Blogs" class="sidebar-link {{ $link('admin.cms.blogs.*') }}">
    <i class="bi bi-pencil-square"></i> <span class="sl">Blogs</span>
</a>
<a href="{{ route('admin.cms.faqs.index') }}" data-label="FAQs" class="sidebar-link {{ $link('admin.cms.faqs.*') }}">
    <i class="bi bi-question-circle"></i> <span class="sl">FAQs</span>
</a>
<a href="{{ route('admin.cms.testimonials.index') }}" data-label="Testimonials" class="sidebar-link {{ $link('admin.cms.testimonials.*') }}">
    <i class="bi bi-star"></i> <span class="sl">Testimonials</span>
</a>
<a href="{{ route('admin.cms.resources.index') }}" data-label="Career Resources" class="sidebar-link {{ $link('admin.cms.resources.*') }}">
    <i class="bi bi-book"></i> <span class="sl">Career Resources</span>
</a>
<a href="{{ route('admin.cms.newsletter.index') }}" data-label="Newsletter" class="sidebar-link {{ $link('admin.cms.newsletter.*') }}">
    <i class="bi bi-envelope"></i> <span class="sl">Newsletter</span>
</a>
<a href="{{ route('admin.cms.enquiries.index') }}" data-label="Enquiries" class="sidebar-link {{ $link('admin.cms.enquiries.*') }}">
    <i class="bi bi-inbox"></i> <span class="sl">Enquiries</span>
    @if($navBadges['enquiries'] > 0)<span class="nav-count">{{ $navBadges['enquiries'] }}</span>@endif
</a>

<div class="sidebar-section">Communication</div>
<a href="{{ route('admin.notifications.index') }}" data-label="Notifications" class="sidebar-link {{ $link('admin.notifications.*') }}">
    <i class="bi bi-bell"></i> <span class="sl">Notifications</span>
</a>
<a href="{{ route('admin.notification-templates.index') }}" data-label="Templates" class="sidebar-link {{ $link('admin.notification-templates.*') }}">
    <i class="bi bi-chat-square-text"></i> <span class="sl">Templates</span>
</a>
<a href="{{ route('admin.support.tickets') }}" data-label="Support Tickets" class="sidebar-link {{ $link('admin.support.*') }}">
    <i class="bi bi-headset"></i> <span class="sl">Support Tickets</span>
    @if($navBadges['tickets'] > 0)<span class="nav-count">{{ $navBadges['tickets'] }}</span>@endif
</a>
<a class="sidebar-link {{ $link('admin.reports.users,admin.reports.messages,admin.jobs.reports') }}" data-label="Reports"
   data-bs-toggle="collapse" href="#sub-reports" role="button" aria-expanded="{{ request()->routeIs('admin.reports.users,admin.reports.messages,admin.jobs.reports') ? 'true' : 'false' }}">
    <i class="bi bi-flag"></i> <span class="sl">Reports</span>
    <i class="bi bi-chevron-right arrow"></i>
</a>
<div class="collapse sidebar-submenu {{ request()->routeIs('admin.reports.users,admin.reports.messages,admin.jobs.reports') ? 'show' : '' }}" id="sub-reports">
    <a href="{{ route('admin.reports.users') }}" class="sidebar-link {{ $link('admin.reports.users') }}"><span class="sl">Reported Users</span></a>
    <a href="{{ route('admin.reports.messages') }}" class="sidebar-link {{ $link('admin.reports.messages') }}"><span class="sl">Reported Messages</span></a>
    <a href="{{ route('admin.jobs.reports') }}" class="sidebar-link {{ $link('admin.jobs.reports') }}"><span class="sl">Job Reports</span></a>
</div>

<div class="sidebar-section">Insights</div>
<a href="{{ route('admin.reports.index') }}" data-label="Reports & Analytics" class="sidebar-link {{ $link('admin.reports.index,admin.reports.show,admin.reports.export,admin.reports.analytics') }}">
    <i class="bi bi-bar-chart"></i> <span class="sl">Reports & Analytics</span>
</a>

<div class="sidebar-section">System</div>
<a href="{{ route('admin.website.branding') }}" data-label="Branding" class="sidebar-link {{ $link('admin.website.*') }}">
    <i class="bi bi-palette"></i> <span class="sl">Branding</span>
</a>
<a href="{{ route('admin.app.index') }}" data-label="App Management" class="sidebar-link {{ $link('admin.app.*') }}">
    <i class="bi bi-phone"></i> <span class="sl">App Management</span>
</a>
<a href="{{ route('admin.roles.index') }}" data-label="Roles & Permissions" class="sidebar-link {{ $link('admin.roles.*') }}">
    <i class="bi bi-shield-lock"></i> <span class="sl">Roles & Permissions</span>
</a>
<a href="{{ route('admin.audit-logs.index') }}" data-label="Audit Logs" class="sidebar-link {{ $link('admin.audit-logs.*') }}">
    <i class="bi bi-journal-check"></i> <span class="sl">Audit Logs</span>
</a>
<a href="{{ route('admin.activity-logs.index') }}" data-label="Activity Logs" class="sidebar-link {{ $link('admin.activity-logs.*') }}">
    <i class="bi bi-clock-history"></i> <span class="sl">Activity Logs</span>
</a>
<a href="{{ route('admin.settings.index') }}" data-label="Settings" class="sidebar-link {{ $link('admin.settings.*') }}">
    <i class="bi bi-sliders"></i> <span class="sl">Settings</span>
</a>
<a href="{{ route('admin.feature-flags.index') }}" data-label="Feature Flags" class="sidebar-link {{ $link('admin.feature-flags.*') }}">
    <i class="bi bi-toggle-on"></i> <span class="sl">Feature Flags</span>
</a>
<a href="{{ route('admin.design-system') }}" data-label="Design System" class="sidebar-link {{ $link('admin.design-system') }}">
    <i class="bi bi-grid-3x3-gap"></i> <span class="sl">Design System</span>
</a>
