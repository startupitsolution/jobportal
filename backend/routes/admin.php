<?php

use App\Http\Controllers\Admin\ApplicationController;
use App\Http\Controllers\Admin\CmsController;
use App\Http\Controllers\Admin\CompanyController as AdminCompanyController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FeatureFlagController;
use App\Http\Controllers\Admin\JobController as AdminJobController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ResumeManagementController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SubscriptionPlanController;
use App\Http\Controllers\Admin\SupportController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin,super-admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/chart-data', [DashboardController::class, 'chartData'])->name('dashboard.chart-data');
    Route::view('/design-system', 'admin.design-system')->name('design-system');

    // ── User management ─────────────────────────────────────────────
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/status', [UserController::class, 'updateStatus'])->name('users.status');
    Route::post('/users/{user}/roles', [UserController::class, 'assignRoles'])->name('users.roles');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/bulk-action', [UserController::class, 'bulkAction'])->name('users.bulk');
    Route::get('/users-export', [UserController::class, 'export'])->name('users.export');

    // ── Employer management ─────────────────────────────────────────
    Route::get('/employers', [UserController::class, 'employers'])->name('employers.index');
    Route::get('/employers/{user}', [UserController::class, 'showEmployer'])->name('employers.show');
    Route::post('/employers/{user}/verify-company', [AdminCompanyController::class, 'verify'])->name('employers.verify');
    Route::post('/employers/{user}/suspend', [UserController::class, 'suspend'])->name('employers.suspend');

    // ── Company management ──────────────────────────────────────────
    Route::get('/companies', [AdminCompanyController::class, 'index'])->name('companies.index');
    Route::get('/companies/create', [AdminCompanyController::class, 'create'])->name('companies.create');
    Route::post('/companies', [AdminCompanyController::class, 'store'])->name('companies.store');
    Route::get('/companies/{company}', [AdminCompanyController::class, 'show'])->name('companies.show');
    Route::get('/companies/{company}/edit', [AdminCompanyController::class, 'edit'])->name('companies.edit');
    Route::put('/companies/{company}', [AdminCompanyController::class, 'update'])->name('companies.update');
    Route::post('/companies/{company}/verify', [AdminCompanyController::class, 'verifyCompany'])->name('companies.verify');
    Route::post('/companies/{company}/reject-verification', [AdminCompanyController::class, 'rejectVerification'])->name('companies.reject-verification');
    Route::post('/companies/{company}/feature', [AdminCompanyController::class, 'toggleFeature'])->name('companies.feature');
    Route::post('/companies/{company}/status', [AdminCompanyController::class, 'updateStatus'])->name('companies.status');
    Route::delete('/companies/{company}', [AdminCompanyController::class, 'destroy'])->name('companies.destroy');
    Route::get('/company-reviews', [AdminCompanyController::class, 'reviews'])->name('companies.reviews');
    Route::post('/company-reviews/{review}/moderate', [AdminCompanyController::class, 'moderateReview'])->name('companies.reviews.moderate');

    // ── Job management ──────────────────────────────────────────────
    Route::get('/jobs', [AdminJobController::class, 'index'])->name('jobs.index');
    Route::get('/jobs/create', [AdminJobController::class, 'create'])->name('jobs.create');
    Route::post('/jobs', [AdminJobController::class, 'store'])->name('jobs.store');
    Route::get('/jobs/{job}', [AdminJobController::class, 'show'])->name('jobs.show');
    Route::get('/jobs/{job}/edit', [AdminJobController::class, 'edit'])->name('jobs.edit');
    Route::put('/jobs/{job}', [AdminJobController::class, 'update'])->name('jobs.update');
    Route::post('/jobs/{job}/approve', [AdminJobController::class, 'approve'])->name('jobs.approve');
    Route::post('/jobs/{job}/reject', [AdminJobController::class, 'reject'])->name('jobs.reject');
    Route::post('/jobs/{job}/feature', [AdminJobController::class, 'toggleFeature'])->name('jobs.feature');
    Route::post('/jobs/{job}/close', [AdminJobController::class, 'close'])->name('jobs.close');
    Route::post('/jobs/bulk-action', [AdminJobController::class, 'bulkAction'])->name('jobs.bulk');
    Route::delete('/jobs/{job}', [AdminJobController::class, 'destroy'])->name('jobs.destroy');
    Route::get('/job-reports', [AdminJobController::class, 'reports'])->name('jobs.reports');
    Route::post('/job-reports/{report}/resolve', [AdminJobController::class, 'resolveReport'])->name('jobs.reports.resolve');

    // ── Job master data ─────────────────────────────────────────────
    Route::get('/master-data/{type}', [MasterDataController::class, 'index'])->name('master-data.index');
    Route::post('/master-data/{type}', [MasterDataController::class, 'store'])->name('master-data.store');
    Route::put('/master-data/{type}/{id}', [MasterDataController::class, 'update'])->name('master-data.update');
    Route::delete('/master-data/{type}/{id}', [MasterDataController::class, 'destroy'])->name('master-data.destroy');
    Route::post('/master-data/{type}/{id}/toggle', [MasterDataController::class, 'toggle'])->name('master-data.toggle');

    // ── Applications & recruitment ──────────────────────────────────
    Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
    Route::get('/interviews', [ApplicationController::class, 'interviews'])->name('interviews.index');
    Route::get('/offers', [ApplicationController::class, 'offers'])->name('offers.index');

    // ── Resume builder management ───────────────────────────────────
    Route::get('/resumes', [ResumeManagementController::class, 'resumes'])->name('resumes.index');
    Route::get('/resume-templates', [ResumeManagementController::class, 'templates'])->name('resume-templates.index');
    Route::post('/resume-templates', [ResumeManagementController::class, 'storeTemplate'])->name('resume-templates.store');
    Route::put('/resume-templates/{template}', [ResumeManagementController::class, 'updateTemplate'])->name('resume-templates.update');
    Route::post('/resume-templates/{template}/toggle', [ResumeManagementController::class, 'toggleTemplate'])->name('resume-templates.toggle');
    Route::delete('/resume-templates/{template}', [ResumeManagementController::class, 'destroyTemplate'])->name('resume-templates.destroy');
    Route::get('/resume-settings', [ResumeManagementController::class, 'settings'])->name('resume-settings');

    // ── Subscription management ─────────────────────────────────────
    Route::get('/subscription-plans', [SubscriptionPlanController::class, 'index'])->name('plans.index');
    Route::get('/subscription-plans/create', [SubscriptionPlanController::class, 'create'])->name('plans.create');
    Route::post('/subscription-plans', [SubscriptionPlanController::class, 'store'])->name('plans.store');
    Route::get('/subscription-plans/{plan}/edit', [SubscriptionPlanController::class, 'edit'])->name('plans.edit');
    Route::put('/subscription-plans/{plan}', [SubscriptionPlanController::class, 'update'])->name('plans.update');
    Route::post('/subscription-plans/{plan}/toggle', [SubscriptionPlanController::class, 'toggle'])->name('plans.toggle');
    Route::delete('/subscription-plans/{plan}', [SubscriptionPlanController::class, 'destroy'])->name('plans.destroy');
    Route::get('/subscriptions', [SubscriptionPlanController::class, 'subscriptions'])->name('subscriptions.index');
    Route::get('/coupons', [SubscriptionPlanController::class, 'coupons'])->name('coupons.index');
    Route::post('/coupons', [SubscriptionPlanController::class, 'storeCoupon'])->name('coupons.store');
    Route::put('/coupons/{coupon}', [SubscriptionPlanController::class, 'updateCoupon'])->name('coupons.update');
    Route::post('/coupons/{coupon}/toggle', [SubscriptionPlanController::class, 'toggleCoupon'])->name('coupons.toggle');
    Route::delete('/coupons/{coupon}', [SubscriptionPlanController::class, 'destroyCoupon'])->name('coupons.destroy');

    // ── Payments & finance ──────────────────────────────────────────
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    Route::get('/refunds', [PaymentController::class, 'refunds'])->name('refunds.index');
    Route::post('/refunds/{refund}/process', [PaymentController::class, 'processRefund'])->name('refunds.process');
    Route::get('/invoices', [PaymentController::class, 'invoices'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [PaymentController::class, 'invoice'])->name('invoices.show');
    Route::get('/revenue', [PaymentController::class, 'revenue'])->name('revenue.index');

    // ── CMS & content ───────────────────────────────────────────────
    Route::get('/cms/homepage-sections', [CmsController::class, 'homepageSections'])->name('cms.homepage-sections');
    Route::post('/cms/homepage-sections/{section}/toggle', [CmsController::class, 'toggleSection'])->name('cms.sections.toggle');
    Route::put('/cms/homepage-sections/{section}', [CmsController::class, 'updateSection'])->name('cms.sections.update');
    Route::post('/cms/homepage-sections/reorder', [CmsController::class, 'reorderSections'])->name('cms.sections.reorder');

    Route::get('/cms/pages', [AdminPageController::class, 'index'])->name('cms.pages.index');
    Route::get('/cms/pages/create', [AdminPageController::class, 'create'])->name('cms.pages.create');
    Route::post('/cms/pages', [AdminPageController::class, 'store'])->name('cms.pages.store');
    Route::get('/cms/pages/{page}/edit', [AdminPageController::class, 'edit'])->name('cms.pages.edit');
    Route::put('/cms/pages/{page}', [AdminPageController::class, 'update'])->name('cms.pages.update');
    Route::delete('/cms/pages/{page}', [AdminPageController::class, 'destroy'])->name('cms.pages.destroy');

    Route::get('/cms/banners', [CmsController::class, 'banners'])->name('cms.banners.index');
    Route::post('/cms/banners', [CmsController::class, 'storeBanner'])->name('cms.banners.store');
    Route::put('/cms/banners/{banner}', [CmsController::class, 'updateBanner'])->name('cms.banners.update');
    Route::delete('/cms/banners/{banner}', [CmsController::class, 'destroyBanner'])->name('cms.banners.destroy');

    Route::get('/cms/blogs', [CmsController::class, 'blogs'])->name('cms.blogs.index');
    Route::get('/cms/blogs/create', [CmsController::class, 'createBlog'])->name('cms.blogs.create');
    Route::post('/cms/blogs', [CmsController::class, 'storeBlog'])->name('cms.blogs.store');
    Route::get('/cms/blogs/{blog}/edit', [CmsController::class, 'editBlog'])->name('cms.blogs.edit');
    Route::put('/cms/blogs/{blog}', [CmsController::class, 'updateBlog'])->name('cms.blogs.update');
    Route::delete('/cms/blogs/{blog}', [CmsController::class, 'destroyBlog'])->name('cms.blogs.destroy');

    Route::get('/cms/faqs', [CmsController::class, 'faqs'])->name('cms.faqs.index');
    Route::post('/cms/faqs', [CmsController::class, 'storeFaq'])->name('cms.faqs.store');
    Route::put('/cms/faqs/{faq}', [CmsController::class, 'updateFaq'])->name('cms.faqs.update');
    Route::delete('/cms/faqs/{faq}', [CmsController::class, 'destroyFaq'])->name('cms.faqs.destroy');

    Route::get('/cms/testimonials', [CmsController::class, 'testimonials'])->name('cms.testimonials.index');
    Route::post('/cms/testimonials', [CmsController::class, 'storeTestimonial'])->name('cms.testimonials.store');
    Route::put('/cms/testimonials/{testimonial}', [CmsController::class, 'updateTestimonial'])->name('cms.testimonials.update');
    Route::delete('/cms/testimonials/{testimonial}', [CmsController::class, 'destroyTestimonial'])->name('cms.testimonials.destroy');

    Route::get('/cms/career-resources', [CmsController::class, 'careerResources'])->name('cms.resources.index');
    Route::post('/cms/career-resources', [CmsController::class, 'storeResource'])->name('cms.resources.store');
    Route::put('/cms/career-resources/{resource}', [CmsController::class, 'updateResource'])->name('cms.resources.update');
    Route::delete('/cms/career-resources/{resource}', [CmsController::class, 'destroyResource'])->name('cms.resources.destroy');

    Route::get('/cms/newsletter', [CmsController::class, 'newsletterSubscribers'])->name('cms.newsletter.index');
    Route::get('/cms/contact-enquiries', [CmsController::class, 'contactEnquiries'])->name('cms.enquiries.index');
    Route::post('/cms/contact-enquiries/{enquiry}/status', [CmsController::class, 'updateEnquiryStatus'])->name('cms.enquiries.status');

    // ── Notifications ───────────────────────────────────────────────
    Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/create', [AdminNotificationController::class, 'create'])->name('notifications.create');
    Route::post('/notifications', [AdminNotificationController::class, 'send'])->name('notifications.send');
    Route::get('/notification-templates', [AdminNotificationController::class, 'templates'])->name('notification-templates.index');
    Route::post('/notification-templates', [AdminNotificationController::class, 'storeTemplate'])->name('notification-templates.store');
    Route::put('/notification-templates/{template}', [AdminNotificationController::class, 'updateTemplate'])->name('notification-templates.update');

    // ── Reports & analytics ─────────────────────────────────────────
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/analytics-data', [ReportController::class, 'analyticsData'])->name('reports.analytics');
    Route::get('/reports/{type}', [ReportController::class, 'show'])->name('reports.show');
    Route::get('/reports/{type}/export', [ReportController::class, 'export'])->name('reports.export');

    // ── Support & moderation ────────────────────────────────────────
    Route::get('/support-tickets', [SupportController::class, 'tickets'])->name('support.tickets');
    Route::get('/support-tickets/{ticket}', [SupportController::class, 'showTicket'])->name('support.tickets.show');
    Route::post('/support-tickets/{ticket}/reply', [SupportController::class, 'replyTicket'])->name('support.tickets.reply');
    Route::post('/support-tickets/{ticket}/status', [SupportController::class, 'updateTicketStatus'])->name('support.tickets.status');
    Route::get('/reported-users', [SupportController::class, 'reportedUsers'])->name('reports.users');
    Route::post('/reported-users/{report}/resolve', [SupportController::class, 'resolveUserReport'])->name('reports.users.resolve');
    Route::get('/reported-messages', [SupportController::class, 'reportedMessages'])->name('reports.messages');

    // ── Website & app management ────────────────────────────────────
    Route::get('/website/branding', [SettingController::class, 'branding'])->name('website.branding');
    Route::post('/website/branding', [SettingController::class, 'updateBranding'])->name('website.branding.update');
    Route::get('/app-management', [SettingController::class, 'appManagement'])->name('app.index');
    Route::post('/app-management/navigation/{item}/toggle', [SettingController::class, 'toggleNavItem'])->name('app.nav.toggle');
    Route::post('/app-management/versions', [SettingController::class, 'storeAppVersion'])->name('app.versions.store');
    Route::post('/app-management/onboarding', [SettingController::class, 'storeOnboarding'])->name('app.onboarding.store');
    Route::put('/app-management/onboarding/{screen}', [SettingController::class, 'updateOnboarding'])->name('app.onboarding.update');
    Route::delete('/app-management/onboarding/{screen}', [SettingController::class, 'destroyOnboarding'])->name('app.onboarding.destroy');

    // ── Roles & permissions ─────────────────────────────────────────
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::post('/roles/{role}/permissions', [RoleController::class, 'syncPermissions'])->name('roles.permissions');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    Route::get('/audit-logs', [RoleController::class, 'auditLogs'])->name('audit-logs.index');
    Route::get('/activity-logs', [RoleController::class, 'activityLogs'])->name('activity-logs.index');

    // ── System settings ─────────────────────────────────────────────
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::get('/feature-flags', [FeatureFlagController::class, 'index'])->name('feature-flags.index');
    Route::post('/feature-flags/{flag}/toggle', [FeatureFlagController::class, 'toggle'])->name('feature-flags.toggle');
    Route::post('/cache/clear', [SettingController::class, 'clearCache'])->name('cache.clear');
});
