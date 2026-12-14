<?php

use App\Http\Controllers\Candidate\ApplicationController;
use App\Http\Controllers\Candidate\DashboardController;
use App\Http\Controllers\Candidate\JobAlertController;
use App\Http\Controllers\Candidate\ProfileController;
use App\Http\Controllers\Candidate\ResumeBuilderController;
use App\Http\Controllers\Candidate\ResumeController;
use App\Http\Controllers\Candidate\SettingsController;
use App\Http\Controllers\Candidate\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:candidate'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    Route::post('/profile/experience', [ProfileController::class, 'addExperience'])->name('profile.experience.store');
    Route::delete('/profile/experience/{id}', [ProfileController::class, 'deleteExperience'])->name('profile.experience.destroy');
    Route::post('/profile/education', [ProfileController::class, 'addEducation'])->name('profile.education.store');
    Route::delete('/profile/education/{id}', [ProfileController::class, 'deleteEducation'])->name('profile.education.destroy');
    Route::post('/profile/skills', [ProfileController::class, 'updateSkills'])->name('profile.skills.update');
    Route::post('/profile/projects', [ProfileController::class, 'addProject'])->name('profile.projects.store');
    Route::post('/profile/certifications', [ProfileController::class, 'addCertification'])->name('profile.certifications.store');
    Route::put('/profile/privacy', [ProfileController::class, 'updatePrivacy'])->name('profile.privacy');

    // Resumes & documents
    Route::get('/resumes', [ResumeController::class, 'index'])->name('resumes.index');
    Route::post('/resumes/upload', [ResumeController::class, 'upload'])->name('resumes.upload');
    Route::delete('/resumes/documents/{document}', [ResumeController::class, 'deleteDocument'])->name('resumes.documents.destroy');
    Route::post('/resumes/documents/{document}/primary', [ResumeController::class, 'setPrimary'])->name('resumes.documents.primary');
    Route::get('/resumes/documents/{document}/download', [ResumeController::class, 'download'])->name('resumes.documents.download');

    // Resume builder
    Route::middleware('feature:resume_builder')->group(function () {
        Route::get('/resume-builder', [ResumeBuilderController::class, 'index'])->name('resume-builder.index');
        Route::get('/resume-builder/templates', [ResumeBuilderController::class, 'templates'])->name('resume-builder.templates');
        Route::get('/resume-builder/create/{template}', [ResumeBuilderController::class, 'create'])->name('resume-builder.create');
        Route::get('/resume-builder/{resume}/edit', [ResumeBuilderController::class, 'edit'])->name('resume-builder.edit');
        Route::put('/resume-builder/{resume}', [ResumeBuilderController::class, 'update'])->name('resume-builder.update');
        Route::get('/resume-builder/{resume}/preview', [ResumeBuilderController::class, 'preview'])->name('resume-builder.preview');
        Route::get('/resume-builder/{resume}/download', [ResumeBuilderController::class, 'download'])->name('resume-builder.download');
        Route::post('/resume-builder/{resume}/duplicate', [ResumeBuilderController::class, 'duplicate'])->name('resume-builder.duplicate');
        Route::delete('/resume-builder/{resume}', [ResumeBuilderController::class, 'destroy'])->name('resume-builder.destroy');
        Route::post('/resume-builder/{resume}/primary', [ResumeBuilderController::class, 'setPrimary'])->name('resume-builder.primary');
    });

    // Applications & tracking
    Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
    Route::post('/applications/{application}/withdraw', [ApplicationController::class, 'withdraw'])->name('applications.withdraw');

    // Saved jobs & followed companies
    Route::get('/saved-jobs', [DashboardController::class, 'savedJobs'])->name('saved-jobs.index');
    Route::get('/followed-companies', [DashboardController::class, 'followedCompanies'])->name('followed-companies.index');
    Route::get('/recommended-jobs', [DashboardController::class, 'recommendedJobs'])->name('recommended-jobs.index');

    // Interviews & offers
    Route::get('/interviews', [ApplicationController::class, 'interviews'])->name('interviews.index');
    Route::get('/offers', [ApplicationController::class, 'offers'])->name('offers.index');
    Route::post('/offers/{offer}/respond', [ApplicationController::class, 'respondOffer'])->name('offers.respond');

    // Job alerts
    Route::middleware('feature:job_alerts')->group(function () {
        Route::get('/job-alerts', [JobAlertController::class, 'index'])->name('job-alerts.index');
        Route::post('/job-alerts', [JobAlertController::class, 'store'])->name('job-alerts.store');
        Route::delete('/job-alerts/{alert}', [JobAlertController::class, 'destroy'])->name('job-alerts.destroy');
        Route::post('/job-alerts/{alert}/toggle', [JobAlertController::class, 'toggle'])->name('job-alerts.toggle');
    });

    // Subscription & payments
    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
    Route::post('/subscription/subscribe/{plan}', [SubscriptionController::class, 'subscribe'])->name('subscription.subscribe');
    Route::post('/subscription/{subscription}/cancel', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');
    Route::get('/payments', [SubscriptionController::class, 'payments'])->name('payments.index');

    // Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::put('/settings/notifications', [SettingsController::class, 'updateNotifications'])->name('settings.notifications');
    Route::delete('/settings/account', [SettingsController::class, 'deleteAccount'])->name('settings.delete-account');
});
