<?php

use App\Http\Controllers\Api\V1\AdminApiController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CandidateController;
use App\Http\Controllers\Api\V1\EmployerController;
use App\Http\Controllers\Api\V1\MessagingController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PublicController;
use App\Http\Controllers\Api\V1\SupportController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {

    // ── Auth ────────────────────────────────────────────────────────
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1');
        Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
        Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');
        Route::post('verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:10,1');

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
        });
    });

    // ── Public ──────────────────────────────────────────────────────
    Route::get('home', [PublicController::class, 'home']);
    Route::get('banners', [PublicController::class, 'banners']);
    Route::get('app-config', [PublicController::class, 'appConfig']);
    Route::get('jobs', [PublicController::class, 'jobs']);
    Route::get('jobs/suggest', [PublicController::class, 'jobSuggestions']);
    Route::get('jobs/{job:slug}', [PublicController::class, 'jobShow']);
    Route::get('categories', [PublicController::class, 'categories']);
    Route::get('companies', [PublicController::class, 'companies']);
    Route::get('companies/{company:slug}', [PublicController::class, 'companyShow']);
    Route::get('locations', [PublicController::class, 'locations']);
    Route::get('plans', [PublicController::class, 'plans']);
    Route::get('pages/{page:slug}', [PublicController::class, 'page']);
    Route::get('blogs', [PublicController::class, 'blogs']);
    Route::get('blogs/{blog:slug}', [PublicController::class, 'blogShow']);
    Route::get('faqs', [PublicController::class, 'faqs']);
    Route::get('skills', [PublicController::class, 'skills']);
    Route::get('master-data', [PublicController::class, 'masterData']);
    Route::get('career-resources', [PublicController::class, 'careerResources']);
    Route::post('contact', [PublicController::class, 'contact'])->middleware('throttle:10,1');
    Route::post('newsletter', [PublicController::class, 'newsletter'])->middleware('throttle:10,1');
    Route::post('payments/webhook/{gateway}', [PaymentController::class, 'webhook'])->name('payments.webhook');

    // ── Authenticated ───────────────────────────────────────────────
    Route::middleware('auth:sanctum')->group(function () {
        // Job interactions (candidate)
        Route::post('jobs/{job}/apply', [CandidateController::class, 'apply']);
        Route::post('jobs/{job}/save', [CandidateController::class, 'saveJob']);
        Route::delete('jobs/{job}/save', [CandidateController::class, 'unsaveJob']);
        Route::post('jobs/{job}/report', [CandidateController::class, 'reportJob']);
        Route::post('companies/{company}/follow', [CandidateController::class, 'followCompany']);
        Route::delete('companies/{company}/follow', [CandidateController::class, 'unfollowCompany']);
        Route::post('companies/{company}/reviews', [CandidateController::class, 'reviewCompany']);

        // Candidate
        Route::prefix('candidate')->group(function () {
            Route::get('dashboard', [CandidateController::class, 'dashboard']);
            Route::get('profile', [CandidateController::class, 'profile']);
            Route::patch('profile', [CandidateController::class, 'updateProfile']);
            Route::post('profile/avatar', [CandidateController::class, 'updateAvatar']);
            Route::post('profile/experience', [CandidateController::class, 'addExperience']);
            Route::put('profile/experience/{id}', [CandidateController::class, 'updateExperience']);
            Route::delete('profile/experience/{id}', [CandidateController::class, 'deleteExperience']);
            Route::post('profile/education', [CandidateController::class, 'addEducation']);
            Route::put('profile/education/{id}', [CandidateController::class, 'updateEducation']);
            Route::delete('profile/education/{id}', [CandidateController::class, 'deleteEducation']);
            Route::post('profile/skills', [CandidateController::class, 'updateSkills']);
            Route::put('profile/privacy', [CandidateController::class, 'updatePrivacy']);
            Route::post('profile/{relation}', [CandidateController::class, 'storeProfileEntry'])
                ->where('relation', 'projects|certifications|languages');
            Route::put('profile/{relation}/{id}', [CandidateController::class, 'updateProfileEntry'])
                ->where('relation', 'projects|certifications|languages');
            Route::delete('profile/{relation}/{id}', [CandidateController::class, 'deleteProfileEntry'])
                ->where('relation', 'projects|certifications|languages');
            Route::put('profile/preferences', [CandidateController::class, 'updatePreferences']);
            Route::get('resumes', [CandidateController::class, 'resumes']);
            Route::post('resumes', [CandidateController::class, 'storeResume']);
            Route::get('resumes/{resume}', [CandidateController::class, 'resumeShow']);
            Route::put('resumes/{resume}', [CandidateController::class, 'updateResume']);
            Route::delete('resumes/{resume}', [CandidateController::class, 'deleteResume']);
            Route::get('resumes/{resume}/download', [CandidateController::class, 'downloadResume']);
            Route::post('resumes/documents', [CandidateController::class, 'uploadDocument']);
            Route::get('applications', [CandidateController::class, 'applications']);
            Route::get('applications/{application}', [CandidateController::class, 'applicationShow']);
            Route::post('applications/{application}/withdraw', [CandidateController::class, 'withdraw']);
            Route::get('saved-jobs', [CandidateController::class, 'savedJobs']);
            Route::get('followed-companies', [CandidateController::class, 'followedCompanies']);
            Route::get('interviews', [CandidateController::class, 'interviews']);
            Route::get('offers', [CandidateController::class, 'offers']);
            Route::post('offers/{offer}/respond', [CandidateController::class, 'respondOffer']);
            Route::get('job-alerts', [CandidateController::class, 'jobAlerts']);
            Route::post('job-alerts', [CandidateController::class, 'storeJobAlert']);
            Route::delete('job-alerts/{alert}', [CandidateController::class, 'deleteJobAlert']);
            Route::get('resume-templates', [CandidateController::class, 'resumeTemplates']);
        });

        // Employer
        Route::prefix('employer')->group(function () {
            Route::get('dashboard', [EmployerController::class, 'dashboard']);
            Route::get('company', [EmployerController::class, 'company']);
            Route::patch('company', [EmployerController::class, 'updateCompany']);
            Route::post('company/logo', [EmployerController::class, 'updateLogo']);
            Route::post('company/verification', [EmployerController::class, 'submitVerification']);
            Route::get('jobs', [EmployerController::class, 'jobs']);
            Route::post('jobs', [EmployerController::class, 'storeJob']);
            Route::get('jobs/{job}', [EmployerController::class, 'jobShow']);
            Route::patch('jobs/{job}', [EmployerController::class, 'updateJob']);
            Route::post('jobs/{job}/status', [EmployerController::class, 'changeJobStatus']);
            Route::post('jobs/{job}/duplicate', [EmployerController::class, 'duplicateJob']);
            Route::delete('jobs/{job}', [EmployerController::class, 'deleteJob']);
            Route::get('applicants', [EmployerController::class, 'applicants']);
            Route::post('applicants/bulk-status', [EmployerController::class, 'bulkUpdateApplicationStatus']);
            Route::get('applicants/{application}', [EmployerController::class, 'applicantShow']);
            Route::patch('applications/{application}/status', [EmployerController::class, 'updateApplicationStatus']);
            Route::post('applications/{application}/notes', [EmployerController::class, 'addNote']);
            Route::post('interviews', [EmployerController::class, 'scheduleInterview']);
            Route::get('interviews', [EmployerController::class, 'interviews']);
            Route::post('offers', [EmployerController::class, 'sendOffer']);
            Route::get('offers', [EmployerController::class, 'offers']);
            Route::get('candidates', [EmployerController::class, 'searchCandidates']);
            Route::get('candidates/{user}', [EmployerController::class, 'candidateShow']);
            Route::post('candidates/{user}/save', [EmployerController::class, 'saveCandidate']);
            Route::delete('candidates/{user}/save', [EmployerController::class, 'unsaveCandidate']);
            Route::get('saved-candidates', [EmployerController::class, 'savedCandidates']);
            Route::get('talent-pools', [EmployerController::class, 'talentPools']);
            Route::post('talent-pools', [EmployerController::class, 'storeTalentPool']);
            Route::post('talent-pools/{pool}/candidates/{user}', [EmployerController::class, 'addTalentPoolCandidate']);
            Route::delete('talent-pools/{pool}/candidates/{user}', [EmployerController::class, 'removeTalentPoolCandidate']);
            Route::get('analytics', [EmployerController::class, 'analytics']);
            Route::get('team', [EmployerController::class, 'team']);
            Route::post('team/invite', [EmployerController::class, 'inviteTeamMember']);
        });

        // Messaging & notifications
        Route::get('conversations', [MessagingController::class, 'conversations']);
        Route::post('conversations', [MessagingController::class, 'startConversation']);
        Route::get('conversations/{conversation}/messages', [MessagingController::class, 'messages']);
        Route::post('conversations/{conversation}/messages', [MessagingController::class, 'sendMessage']);
        Route::post('conversations/{conversation}/read', [MessagingController::class, 'markRead']);
        Route::post('messages/{message}/report', [MessagingController::class, 'reportMessage']);
        Route::get('messages/{message}/attachments/{attachment}', [MessagingController::class, 'downloadAttachment']);
        Route::get('users/{user}/block-status', [MessagingController::class, 'blockStatus']);
        Route::post('users/{user}/block', [MessagingController::class, 'blockUser']);
        Route::delete('users/{user}/block', [MessagingController::class, 'unblockUser']);
        Route::get('notifications', [MessagingController::class, 'notifications']);
        Route::post('notifications/{id}/read', [MessagingController::class, 'markNotificationRead']);
        Route::post('notifications/read-all', [MessagingController::class, 'markAllNotificationsRead']);
        Route::post('device-tokens', [MessagingController::class, 'registerDeviceToken']);
        Route::delete('device-tokens', [MessagingController::class, 'removeDeviceToken']);

        // Payments & subscriptions
        Route::get('subscriptions', [PaymentController::class, 'subscriptions']);
        Route::post('payments/create-order', [PaymentController::class, 'createOrder'])->middleware('throttle:20,1');
        Route::post('payments/verify', [PaymentController::class, 'verify'])->middleware('throttle:20,1');
        Route::get('payments/history', [PaymentController::class, 'history']);
        Route::post('payments/{payment}/refund-request', [PaymentController::class, 'requestRefund']);
        Route::get('invoices', [PaymentController::class, 'invoices']);
        Route::get('invoices/{invoice}', [PaymentController::class, 'invoiceShow']);
        Route::post('coupons/validate', [PaymentController::class, 'validateCoupon'])->middleware('throttle:30,1');
        Route::post('subscriptions/{subscription}/cancel', [PaymentController::class, 'cancelSubscription']);

        // Support
        Route::get('support/categories', [SupportController::class, 'categories']);
        Route::get('support/tickets', [SupportController::class, 'tickets']);
        Route::post('support/tickets', [SupportController::class, 'storeTicket'])->middleware('throttle:10,1');
        Route::get('support/tickets/{ticket}', [SupportController::class, 'ticketShow']);
        Route::post('support/tickets/{ticket}/messages', [SupportController::class, 'replyTicket']);
        Route::post('support/tickets/{ticket}/reply', [SupportController::class, 'replyTicket']);
        Route::post('support/tickets/{ticket}/close', [SupportController::class, 'closeTicket']);

        // Admin API (admin users only — guarded in controller)
        Route::prefix('admin')->group(function () {
            Route::get('dashboard', [AdminApiController::class, 'dashboard']);
            Route::get('jobs', [AdminApiController::class, 'jobs']);
            Route::post('jobs/{job}/approve', [AdminApiController::class, 'approveJob']);
            Route::post('jobs/{job}/reject', [AdminApiController::class, 'rejectJob']);
            Route::get('companies', [AdminApiController::class, 'companies']);
            Route::post('companies/{company}/verify', [AdminApiController::class, 'verifyCompany']);
            Route::post('companies/{company}/reject-verification', [AdminApiController::class, 'rejectCompanyVerification']);
            Route::get('users', [AdminApiController::class, 'users']);
            Route::post('users/{user}/status', [AdminApiController::class, 'updateUserStatus']);
            Route::get('support/tickets', [AdminApiController::class, 'supportTickets']);
            Route::get('support/tickets/{ticket}', [SupportController::class, 'ticketShow']);
            Route::post('support/tickets/{ticket}/messages', [SupportController::class, 'replyTicket']);
            Route::post('support/tickets/{ticket}/reply', [SupportController::class, 'replyTicket']);
            Route::post('support/tickets/{ticket}/close', [SupportController::class, 'closeTicket']);
        });

        // Account
        Route::put('account/password', [AuthController::class, 'changePassword']);
        Route::get('account/notification-preferences', [AuthController::class, 'notificationPreferences']);
        Route::put('account/notification-preferences', [AuthController::class, 'updateNotificationPreferences']);
        Route::get('account/sessions', [AuthController::class, 'sessions']);
        Route::post('account/logout-others', [AuthController::class, 'logoutOthers']);
        Route::delete('account', [AuthController::class, 'deleteAccount']);
    });
});
