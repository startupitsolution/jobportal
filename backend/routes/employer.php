<?php

use App\Http\Controllers\Employer\AnalyticsController;
use App\Http\Controllers\Employer\ApplicantController;
use App\Http\Controllers\Employer\CandidateSearchController;
use App\Http\Controllers\Employer\CompanyController;
use App\Http\Controllers\Employer\DashboardController;
use App\Http\Controllers\Employer\InterviewController;
use App\Http\Controllers\Employer\JobController;
use App\Http\Controllers\Employer\OfferController;
use App\Http\Controllers\Employer\SettingsController;
use App\Http\Controllers\Employer\SubscriptionController;
use App\Http\Controllers\Employer\TeamController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:employer'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Company profile & verification
    Route::get('/company', [CompanyController::class, 'show'])->name('company.show');
    Route::get('/company/edit', [CompanyController::class, 'edit'])->name('company.edit');
    Route::put('/company', [CompanyController::class, 'update'])->name('company.update');
    Route::post('/company/logo', [CompanyController::class, 'updateLogo'])->name('company.logo');
    Route::post('/company/cover', [CompanyController::class, 'updateCover'])->name('company.cover');
    Route::post('/company/gallery', [CompanyController::class, 'addGalleryImage'])->name('company.gallery.store');
    Route::delete('/company/gallery/{gallery}', [CompanyController::class, 'deleteGalleryImage'])->name('company.gallery.destroy');
    Route::get('/company/verification', [CompanyController::class, 'verification'])->name('company.verification');
    Route::post('/company/verification', [CompanyController::class, 'submitVerification'])->name('company.verification.submit');

    // Job management
    Route::get('/jobs', [JobController::class, 'index'])->name('jobs.index');
    Route::get('/jobs/create', [JobController::class, 'create'])->name('jobs.create');
    Route::post('/jobs', [JobController::class, 'store'])->name('jobs.store');
    Route::get('/jobs/{job}', [JobController::class, 'show'])->name('jobs.show');
    Route::get('/jobs/{job}/edit', [JobController::class, 'edit'])->name('jobs.edit');
    Route::put('/jobs/{job}', [JobController::class, 'update'])->name('jobs.update');
    Route::post('/jobs/{job}/status', [JobController::class, 'changeStatus'])->name('jobs.status');
    Route::post('/jobs/{job}/duplicate', [JobController::class, 'duplicate'])->name('jobs.duplicate');
    Route::delete('/jobs/{job}', [JobController::class, 'destroy'])->name('jobs.destroy');
    Route::get('/jobs/{job}/applications', [JobController::class, 'applications'])->name('jobs.applications');

    // Applicant management
    Route::get('/applicants', [ApplicantController::class, 'index'])->name('applicants.index');
    Route::get('/applicants/board', [ApplicantController::class, 'board'])->name('applicants.board');
    Route::get('/applicants/{application}', [ApplicantController::class, 'show'])->name('applicants.show');
    Route::post('/applicants/{application}/status', [ApplicantController::class, 'updateStatus'])->name('applicants.status');
    Route::post('/applicants/{application}/notes', [ApplicantController::class, 'addNote'])->name('applicants.notes');
    Route::post('/applicants/bulk-status', [ApplicantController::class, 'bulkStatus'])->name('applicants.bulk-status');
    Route::get('/applicants/{application}/resume', [ApplicantController::class, 'viewResume'])->name('applicants.resume');
    Route::get('/applicants/{application}/resume/download', [ApplicantController::class, 'downloadResume'])->name('applicants.resume.download');

    // Interviews
    Route::middleware('feature:interviews')->group(function () {
        Route::get('/interviews', [InterviewController::class, 'index'])->name('interviews.index');
        Route::post('/interviews', [InterviewController::class, 'store'])->name('interviews.store');
        Route::put('/interviews/{interview}', [InterviewController::class, 'update'])->name('interviews.update');
        Route::post('/interviews/{interview}/cancel', [InterviewController::class, 'cancel'])->name('interviews.cancel');
        Route::post('/interviews/{interview}/feedback', [InterviewController::class, 'feedback'])->name('interviews.feedback');
    });

    // Offers
    Route::get('/offers', [OfferController::class, 'index'])->name('offers.index');
    Route::post('/offers', [OfferController::class, 'store'])->name('offers.store');
    Route::get('/offers/{offer}', [OfferController::class, 'show'])->name('offers.show');
    Route::post('/offers/{offer}/send', [OfferController::class, 'send'])->name('offers.send');
    Route::post('/offers/{offer}/revoke', [OfferController::class, 'revoke'])->name('offers.revoke');

    // Candidate search & saved
    Route::middleware('feature:candidate_search')->group(function () {
        Route::get('/candidates', [CandidateSearchController::class, 'index'])->name('candidates.index');
        Route::get('/candidates/{user}', [CandidateSearchController::class, 'show'])->name('candidates.show');
        Route::post('/candidates/{user}/save', [CandidateSearchController::class, 'save'])->name('candidates.save');
        Route::delete('/candidates/{user}/save', [CandidateSearchController::class, 'unsave'])->name('candidates.unsave');
        Route::get('/saved-candidates', [CandidateSearchController::class, 'saved'])->name('saved-candidates.index');
        Route::get('/talent-pools', [CandidateSearchController::class, 'talentPools'])->name('talent-pools.index');
        Route::post('/talent-pools', [CandidateSearchController::class, 'createPool'])->name('talent-pools.store');
    });

    // Team management
    Route::get('/team', [TeamController::class, 'index'])->name('team.index');
    Route::post('/team/invite', [TeamController::class, 'invite'])->name('team.invite');
    Route::post('/team/{member}/toggle', [TeamController::class, 'toggle'])->name('team.toggle');
    Route::delete('/team/{member}', [TeamController::class, 'remove'])->name('team.remove');

    // Subscription & billing
    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
    Route::post('/subscription/subscribe/{plan}', [SubscriptionController::class, 'subscribe'])->name('subscription.subscribe');
    Route::post('/subscription/{subscription}/cancel', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');
    Route::get('/invoices', [SubscriptionController::class, 'invoices'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [SubscriptionController::class, 'invoice'])->name('invoices.show');

    // Analytics & settings
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::put('/settings/notifications', [SettingsController::class, 'updateNotifications'])->name('settings.notifications');
});
