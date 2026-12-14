<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Web\BlogController;
use App\Http\Controllers\Web\CandidateDirectoryController;
use App\Http\Controllers\Web\CompanyController;
use App\Http\Controllers\Web\ContactController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\JobController;
use App\Http\Controllers\Web\MessagingController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\PaymentController;
use App\Http\Controllers\Web\PricingController;
use App\Http\Controllers\Web\ResumeBuilderController;
use App\Models\Blog;
use App\Models\Company;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\Page;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

// ── Public website ────────────────────────────────────────────────
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/jobs', [JobController::class, 'index'])->name('jobs.index');
Route::get('/jobs/{job:slug}', [JobController::class, 'show'])->name('jobs.show');
Route::get('/jobs/category/{category:slug}', [JobController::class, 'index'])->name('jobs.by-category');
Route::get('/remote-jobs', [JobController::class, 'remote'])->name('jobs.remote');
Route::get('/fresher-jobs', [JobController::class, 'fresher'])->name('jobs.fresher');
Route::get('/internship-jobs', [JobController::class, 'internships'])->name('jobs.internships');
Route::get('/featured-jobs', [JobController::class, 'featured'])->name('jobs.featured');
Route::get('/high-salary-jobs', [JobController::class, 'highSalary'])->name('jobs.high-salary');

Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
Route::get('/companies/{company:slug}', [CompanyController::class, 'show'])->name('companies.show');
Route::get('/companies/{company:slug}/reviews', [CompanyController::class, 'reviews'])->name('companies.reviews');

Route::get('/candidates', [CandidateDirectoryController::class, 'index'])->name('candidates.index');

Route::get('/resume-builder', [ResumeBuilderController::class, 'landing'])->name('resume-builder');
Route::get('/pricing', [PricingController::class, 'index'])->name('pricing');

Route::get('/blogs', [BlogController::class, 'index'])->name('blogs.index');
Route::get('/blogs/{blog:slug}', [BlogController::class, 'show'])->name('blogs.show');
Route::get('/career-resources', [BlogController::class, 'resources'])->name('career-resources');
Route::get('/interview-preparation', [BlogController::class, 'interviewPrep'])->name('interview-prep');
Route::get('/salary-guide', [BlogController::class, 'salaryGuide'])->name('salary-guide');

Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'submit'])->name('contact.submit');
Route::post('/newsletter', [ContactController::class, 'newsletter'])->name('newsletter.subscribe');
Route::get('/help-center', [PageController::class, 'help'])->name('help');
Route::get('/faqs', [PageController::class, 'faqs'])->name('faqs');
Route::get('/page/{page:slug}', [PageController::class, 'show'])->name('page.show');

// Dynamic XML sitemap for public pages (cached for 1 hour)
Route::get('/sitemap.xml', function () {
    $xml = Cache::remember('sitemap.xml.v1', 3600, function () {
        $urls = collect([
            ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('jobs.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('jobs.remote'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => route('jobs.fresher'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => route('jobs.internships'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => route('jobs.featured'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => route('jobs.high-salary'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => route('companies.index'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('candidates.index'), 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => route('resume-builder'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => route('pricing'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => route('blogs.index'), 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => route('career-resources'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => route('interview-prep'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => route('salary-guide'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => route('contact'), 'priority' => '0.5', 'changefreq' => 'yearly'],
            ['loc' => route('help'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => route('faqs'), 'priority' => '0.5', 'changefreq' => 'monthly'],
        ]);

        JobCategory::where('is_active', true)->orderBy('sort_order')->get(['slug', 'updated_at'])
            ->each(fn ($c) => $urls->push(['loc' => route('jobs.by-category', $c->slug), 'lastmod' => $c->updated_at?->toAtomString(), 'priority' => '0.7', 'changefreq' => 'weekly']));

        Job::where('status', 'active')->select('slug', 'updated_at')->orderByDesc('updated_at')->limit(5000)->get()
            ->each(fn ($j) => $urls->push(['loc' => route('jobs.show', $j->slug), 'lastmod' => $j->updated_at?->toAtomString(), 'priority' => '0.8', 'changefreq' => 'weekly']));

        Company::where('status', 'active')->select('slug', 'updated_at')->orderByDesc('updated_at')->limit(5000)->get()
            ->each(fn ($c) => $urls->push(['loc' => route('companies.show', $c->slug), 'lastmod' => $c->updated_at?->toAtomString(), 'priority' => '0.7', 'changefreq' => 'weekly']));

        Blog::published()->select('slug', 'updated_at')->orderByDesc('updated_at')->limit(2000)->get()
            ->each(fn ($b) => $urls->push(['loc' => route('blogs.show', $b->slug), 'lastmod' => $b->updated_at?->toAtomString(), 'priority' => '0.6', 'changefreq' => 'monthly']));

        Page::where('is_active', true)->select('slug', 'updated_at')->get()
            ->each(fn ($p) => $urls->push(['loc' => route('page.show', $p->slug), 'lastmod' => $p->updated_at?->toAtomString(), 'priority' => '0.4', 'changefreq' => 'yearly']));

        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls->unique('loc') as $u) {
            $out .= "  <url>\n    <loc>" . htmlspecialchars($u['loc'], ENT_XML1) . "</loc>\n";
            if (!empty($u['lastmod'])) {
                $out .= "    <lastmod>" . $u['lastmod'] . "</lastmod>\n";
            }
            $out .= "    <changefreq>" . $u['changefreq'] . "</changefreq>\n"
                . "    <priority>" . $u['priority'] . "</priority>\n  </url>\n";
        }
        return $out . "</urlset>";
    });

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');

// ── Authentication ────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.submit');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendReset'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// ── Authenticated shared routes ───────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::post('/jobs/{job}/save', [JobController::class, 'save'])->name('jobs.save');
    Route::delete('/jobs/{job}/save', [JobController::class, 'unsave'])->name('jobs.unsave');
    Route::post('/jobs/{job}/report', [JobController::class, 'report'])->name('jobs.report');
    Route::post('/jobs/{job}/apply', [JobController::class, 'apply'])->name('jobs.apply');
    Route::post('/companies/{company}/follow', [CompanyController::class, 'follow'])->name('companies.follow');
    Route::post('/companies/{company}/reviews', [CompanyController::class, 'submitReview'])->name('companies.review.store');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/payments/verify', [PaymentController::class, 'verify'])->name('payments.verify');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::middleware('feature:messaging')->group(function () {
        Route::get('/messages', [MessagingController::class, 'index'])->name('messages.index');
        Route::get('/messages/{conversation}', [MessagingController::class, 'show'])->name('messages.show');
        Route::post('/messages/{conversation}', [MessagingController::class, 'send'])->name('messages.send');
        Route::post('/messages/start/{user}', [MessagingController::class, 'start'])->name('messages.start');
    });
});
