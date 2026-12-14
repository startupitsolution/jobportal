<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Blog;
use App\Models\City;
use App\Models\Company;
use App\Models\ExperienceLevel;
use App\Models\Faq;
use App\Models\HomepageSection;
use App\Models\Industry;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\ResumeTemplate;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function index()
    {
        $sections = HomepageSection::where('is_enabled', true)
            ->whereIn('platform', ['web', 'both'])
            ->orderBy('sort_order')
            ->get()
            ->keyBy('key');

        $data = ['sections' => $sections];

        // Platform-wide stats — real DB counts, cached for 5 minutes.
        if ($sections->has('hero') || $sections->has('stats') || $sections->has('success_stories')) {
            $data['stats'] = Cache::remember('home.stats', 300, fn () => [
                'active_jobs' => Job::where('status', 'active')->count(),
                'companies' => Company::count(),
                'candidates' => \App\Models\User::where('user_type', 'candidate')->count(),
                'placements' => \App\Models\JobApplication::where('status', 'hired')->count(),
            ]);
        }

        if ($sections->has('hero')) {
            // Same visibility window logic as the public API banner endpoint.
            $data['banners'] = Banner::where('placement', 'web_hero')->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
                ->orderBy('sort_order')->get();

            $data['experienceLevels'] = Cache::remember('home.experience_levels', 300, fn () =>
                ExperienceLevel::where('is_active', true)->orderBy('sort_order')->get()
            );

            // Real popular search terms derived from active categories.
            $data['popularSearchTerms'] = Cache::remember('home.popular_search_terms', 300, fn () =>
                JobCategory::where('is_active', true)->where('is_popular', true)
                    ->orderBy('sort_order')->limit(5)->pluck('name')->all()
            );
        }

        if ($sections->has('popular_categories')) {
            $limit = $sections['popular_categories']?->config['limit'] ?? 8;
            $data['popularCategories'] = Cache::remember("home.popular_categories.{$limit}", 300, fn () =>
                JobCategory::where('is_active', true)
                    ->withCount(['jobs' => fn ($q) => $q->where('status', 'active')])
                    ->orderByDesc('is_popular')->orderBy('sort_order')->take($limit)->get()
            );
        }

        if ($sections->has('featured_jobs')) {
            $data['featuredJobs'] = Job::with(['company', 'city', 'jobType', 'workMode', 'skills', 'experienceLevel'])
                ->published()->where('is_featured', true)->latest('published_at')
                ->take($sections['featured_jobs']?->config['limit'] ?? 6)->get();
        }

        if ($sections->has('latest_jobs')) {
            $data['latestJobs'] = Job::with(['company', 'city', 'jobType', 'workMode', 'skills', 'experienceLevel'])
                ->published()->latest('published_at')
                ->take($sections['latest_jobs']?->config['limit'] ?? 8)->get();
        }

        if ($sections->has('recommended_jobs')) {
            // NOTE: random selection, not personalized — the view labels this honestly.
            $data['recommendedJobs'] = Job::with(['company', 'city', 'jobType', 'workMode', 'skills', 'experienceLevel'])
                ->published()->inRandomOrder()
                ->take($sections['recommended_jobs']?->config['limit'] ?? 6)->get();
        }

        if ($sections->has('top_companies')) {
            $limit = $sections['top_companies']?->config['limit'] ?? 8;
            $data['topCompanies'] = Cache::remember("home.top_companies.{$limit}", 300, fn () =>
                Company::where('status', 'active')
                    ->where('verification_status', 'verified')
                    ->with('industry')
                    ->withCount(['jobs' => fn ($q) => $q->where('status', 'active')])
                    ->orderByDesc('is_featured')->orderByDesc('jobs_count')
                    ->take($limit)->get()
            );
        }

        if ($sections->has('jobs_by_city')) {
            $data['popularCities'] = Cache::remember('home.popular_cities', 300, fn () =>
                City::where('is_popular', true)->where('is_active', true)
                    ->withCount(['jobs' => fn ($q) => $q->where('status', 'active')])
                    ->orderByDesc('jobs_count')->take(12)->get()
            );
        }

        if ($sections->has('remote_jobs')) {
            $data['remoteJobs'] = Job::with(['company', 'jobType', 'workMode', 'skills', 'experienceLevel'])
                ->published()->where('is_remote', true)->latest('published_at')
                ->take(6)->get();
        }

        if ($sections->has('fresher_jobs')) {
            $data['fresherJobs'] = Job::with(['company', 'jobType', 'workMode', 'skills', 'experienceLevel'])
                ->published()->where('is_fresher_friendly', true)->latest('published_at')
                ->take(6)->get();
        }

        if ($sections->has('high_salary_jobs')) {
            $data['highSalaryJobs'] = Job::with(['company', 'jobType', 'workMode', 'skills', 'experienceLevel'])
                ->published()->whereNotNull('salary_max')
                ->orderByDesc('salary_max')->take(6)->get();
        }

        if ($sections->has('browse_industries')) {
            $data['industries'] = Cache::remember('home.industries', 300, fn () =>
                Industry::where('is_active', true)
                    ->withCount(['jobs' => fn ($q) => $q->where('status', 'active')])
                    ->orderBy('sort_order')->take(12)->get()
            );
        }

        if ($sections->has('resume_builder_promo')) {
            $data['resumeTemplates'] = Cache::remember('home.resume_templates', 300, fn () =>
                ResumeTemplate::where('is_active', true)->orderBy('sort_order')->take(4)->get()
            );
            $data['resumeTemplateCount'] = Cache::remember('home.resume_template_count', 300, fn () =>
                ResumeTemplate::where('is_active', true)->count()
            );
        }

        if ($sections->has('testimonials')) {
            $data['testimonials'] = Cache::remember('home.testimonials', 300, fn () =>
                Testimonial::where('is_active', true)->orderBy('sort_order')->take(6)->get()
            );
        }

        if ($sections->has('career_blogs')) {
            $data['blogs'] = Cache::remember('home.blogs', 300, fn () =>
                Blog::published()->latest('published_at')->take(3)->get()
            );
        }

        if ($sections->has('faqs')) {
            $data['faqs'] = Cache::remember('home.faqs', 300, fn () =>
                Faq::where('is_active', true)->orderBy('sort_order')->take(8)->get()
            );
        }

        if ($sections->has('app_download')) {
            $data['playStoreUrl'] = Setting::get('play_store_url');
            $data['appStoreUrl'] = Setting::get('app_store_url');
        }

        // Saved-job state for the save buttons on job cards.
        if (auth()->check()) {
            $data['savedJobIds'] = auth()->user()->savedJobs()->pluck('job_id')->all();
        }

        return view('website.home', $data);
    }
}
