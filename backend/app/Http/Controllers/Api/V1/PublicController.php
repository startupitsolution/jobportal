<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\AppNavigationItem;
use App\Models\AppOnboardingScreen;
use App\Models\AppVersion;
use App\Models\Banner;
use App\Models\Blog;
use App\Models\City;
use App\Models\Company;
use App\Models\ContactEnquiry;
use App\Models\Country;
use App\Models\ExperienceLevel;
use App\Models\Faq;
use App\Models\FeatureFlag;
use App\Models\HomepageSection;
use App\Models\Industry;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobType;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\Qualification;
use App\Models\Setting;
use App\Models\Skill;
use App\Models\State;
use App\Models\SubscriptionPlan;
use App\Models\Testimonial;
use App\Models\WorkMode;
use App\Services\JobSearchService;
use Illuminate\Http\Request;

class PublicController extends BaseApiController
{
    public function __construct(private JobSearchService $search) {}

    public function home()
    {
        $sections = HomepageSection::where('is_enabled', true)
            ->whereIn('platform', ['app', 'both'])
            ->orderBy('sort_order')
            ->get(['key', 'title', 'subtitle', 'config']);

        $data = ['sections' => $sections->pluck('key')];

        if ($sections->contains('key', 'featured_jobs')) {
            $data['featured_jobs'] = Job::with(['company', 'jobType', 'city'])
                ->published()->where('is_featured', true)->latest()->take(10)->get()
                ->map(fn ($j) => $this->jobCard($j));
        }
        if ($sections->contains('key', 'latest_jobs')) {
            $data['latest_jobs'] = Job::with(['company', 'jobType', 'city'])
                ->published()->latest('published_at')->take(10)->get()
                ->map(fn ($j) => $this->jobCard($j));
        }
        if ($sections->contains('key', 'popular_categories')) {
            $data['categories'] = JobCategory::where('is_active', true)
                ->withCount(['jobs' => fn ($q) => $q->where('status', 'active')])
                ->orderByDesc('is_popular')->take(12)->get()
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'slug' => $c->slug, 'jobs_count' => $c->jobs_count]);
        }
        if ($sections->contains('key', 'top_companies')) {
            $data['companies'] = Company::where('status', 'active')
                ->withCount(['jobs' => fn ($q) => $q->where('status', 'active'), 'followers'])
                ->orderByDesc('is_featured')->orderByDesc('jobs_count')->take(10)->get()
                ->map(fn ($c) => $this->companyCard($c));
        }

        if ($sections->contains('key', 'hero')) {
            $data['banners'] = $this->appBanners();
        }

        if ($sections->contains('key', 'recommended_jobs')) {
            $data['recommended_jobs'] = Job::with(['company', 'jobType', 'city'])
                ->published()->inRandomOrder()
                ->take($this->sectionLimit($sections, 'recommended_jobs', 6))->get()
                ->map(fn ($j) => $this->jobCard($j));
        }
        if ($sections->contains('key', 'remote_jobs')) {
            $data['remote_jobs'] = Job::with(['company', 'jobType', 'city'])
                ->published()->where('is_remote', true)->latest('published_at')
                ->take($this->sectionLimit($sections, 'remote_jobs', 6))->get()
                ->map(fn ($j) => $this->jobCard($j));
        }
        if ($sections->contains('key', 'fresher_jobs')) {
            $data['fresher_jobs'] = Job::with(['company', 'jobType', 'city'])
                ->published()->where('is_fresher_friendly', true)->latest('published_at')
                ->take($this->sectionLimit($sections, 'fresher_jobs', 6))->get()
                ->map(fn ($j) => $this->jobCard($j));
        }
        if ($sections->contains('key', 'jobs_by_city')) {
            $data['popular_cities'] = City::where('is_popular', true)->where('is_active', true)
                ->withCount(['jobs' => fn ($q) => $q->where('status', 'active')])
                ->orderByDesc('jobs_count')
                ->take($this->sectionLimit($sections, 'jobs_by_city', 12))->get()
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'jobs_count' => $c->jobs_count]);
        }
        if ($sections->contains('key', 'browse_industries')) {
            $data['industries'] = Industry::where('is_active', true)
                ->withCount(['jobs' => fn ($q) => $q->where('status', 'active')])
                ->orderBy('sort_order')
                ->take($this->sectionLimit($sections, 'browse_industries', 12))->get()
                ->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'slug' => $i->slug ?? null, 'jobs_count' => $i->jobs_count]);
        }
        if ($sections->contains('key', 'testimonials')) {
            $data['testimonials'] = Testimonial::where('is_active', true)->orderBy('sort_order')
                ->take($this->sectionLimit($sections, 'testimonials', 6))->get()
                ->map(fn ($t) => $t->only('id', 'name', 'designation', 'company', 'avatar', 'content', 'rating'));
        }
        if ($sections->contains('key', 'career_blogs')) {
            $data['blogs'] = Blog::published()->latest('published_at')
                ->take($this->sectionLimit($sections, 'career_blogs', 3))->get()
                ->map(fn ($b) => $b->only('id', 'title', 'slug', 'excerpt', 'cover_image', 'category', 'published_at'));
        }
        if ($sections->contains('key', 'faqs')) {
            $data['faqs'] = Faq::where('is_active', true)->orderBy('sort_order')
                ->take($this->sectionLimit($sections, 'faqs', 6))->get(['question', 'answer', 'category']);
        }

        $data['stats'] = [
            'active_jobs' => Job::where('status', 'active')->count(),
            'companies' => Company::count(),
        ];

        return $this->ok($data);
    }

    /// Lightweight banner feed for app surfaces that don't need the full
    /// `home` payload (e.g. role dashboards).
    public function banners()
    {
        return $this->ok($this->appBanners());
    }

    private function appBanners()
    {
        return Banner::whereIn('placement', ['app_home', 'app_banner', 'web_hero'])
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderBy('sort_order')
            ->get(['id', 'title', 'subtitle', 'image', 'link_url', 'link_text', 'placement'])
            ->map(fn ($b) => [
                'id' => $b->id,
                'title' => $b->title,
                'subtitle' => $b->subtitle,
                'image' => $b->image ? asset('storage/' . $b->image) : null,
                'link_url' => $b->link_url,
                'link_text' => $b->link_text,
                'placement' => $b->placement,
            ]);
    }

    public function appConfig()
    {
        $flags = FeatureFlag::where('is_enabled', true)->pluck('key');

        return $this->ok([
            'app' => [
                'name' => Setting::get('site_name', 'JobPortal'),
                'tagline' => Setting::get('site_tagline', ''),
                'logo_url' => ($logo = Setting::get('site_logo')) ? asset('storage/' . $logo) : null,
                'maintenance_mode' => (bool) Setting::get('app_maintenance_mode', false),
                'maintenance_message' => Setting::get('maintenance_message'),
                'play_store_url' => Setting::get('play_store_url'),
                'app_store_url' => Setting::get('app_store_url'),
            ],
            'theme' => [
                'primary' => Setting::get('primary_color', '#7138E8'),
                'secondary' => Setting::get('secondary_color', '#3155EF'),
                'accent' => Setting::get('accent_color', '#13B8A6'),
            ],
            'features' => $flags,
            'navigation' => AppNavigationItem::where('is_enabled', true)
                ->orderBy('sort_order')->get(['role', 'key', 'label', 'icon', 'route'])
                ->groupBy('role'),
            'onboarding' => AppOnboardingScreen::where('is_active', true)
                ->orderBy('sort_order')->get(['title', 'description', 'image'])
                ->map(fn ($s) => [
                    'title' => $s->title,
                    'description' => $s->description,
                    'image' => $s->image
                        ? (str_starts_with($s->image, 'http') ? $s->image : asset('storage/' . $s->image))
                        : null,
                ]),
            'versions' => AppVersion::orderByDesc('created_at')->get()
                ->groupBy('platform')->map(fn ($g) => $g->first()),
            'force_update' => AppVersion::where('force_update', true)->latest()->first(),
        ]);
    }

    public function jobs(Request $request)
    {
        $jobs = $this->search->search($request->all())->paginate(min((int) $request->query('per_page', 15), 50));
        return $this->paginated($jobs, fn ($j) => $this->jobCard($j));
    }

    public function jobSuggestions(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return $this->ok(['suggestions' => []]);
        }

        $suggestions = Job::published()
            ->where('title', 'like', '%' . $q . '%')
            ->with(['city:id,name', 'state:id,name'])
            ->orderBy('title')
            ->limit(8)
            ->get(['id', 'title', 'slug', 'location_text', 'city_id', 'state_id'])
            ->map(fn ($j) => ['id' => $j->id, 'title' => $j->title, 'slug' => $j->slug, 'location' => $j->location]);

        return $this->ok(['suggestions' => $suggestions]);
    }

    public function jobShow(Job $job)
    {
        abort_unless($job->status === 'active', 404);
        $job->increment('views_count');
        $job->load(['company.industry', 'skills', 'jobType', 'workMode', 'qualification',
            'experienceLevel', 'category', 'city.state', 'screeningQuestions']);

        $user = auth('sanctum')->user();

        return $this->ok([
            'job' => array_merge($this->jobCard($job), [
                'description' => $job->description,
                'responsibilities' => $job->responsibilities,
                'eligibility_criteria' => $job->eligibility_criteria,
                'benefits' => $job->benefits ?? [],
                'screening_questions' => $job->screeningQuestions->map(fn ($q) => [
                    'id' => $q->id, 'question' => $q->question,
                    'type' => $q->type, 'options' => $q->options ? json_decode($q->options) : [],
                    'required' => (bool) $q->is_required,
                ]),
                'has_applied' => $user ? $job->applications()->where('candidate_id', $user->id)->exists() : false,
                'is_saved' => $user ? $user->savedJobs()->where('job_id', $job->id)->exists() : false,
            ]),
        ]);
    }

    public function categories()
    {
        return $this->ok(JobCategory::where('is_active', true)->orderBy('name')
            ->withCount(['jobs' => fn ($q) => $q->where('status', 'active')])
            ->get(['id', 'name', 'slug', 'icon'])
            ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'slug' => $c->slug, 'jobs_count' => $c->jobs_count]));
    }

    public function companies(Request $request)
    {
        $companies = Company::where('status', 'active')
            ->withCount(['jobs' => fn ($q) => $q->where('status', 'active'), 'followers'])
            ->with('industry')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
            ->when($request->boolean('verified'), fn ($q) => $q->where('verification_status', 'verified'))
            ->orderByDesc('jobs_count')
            ->paginate(min((int) $request->query('per_page', 15), 50));

        return $this->paginated($companies, fn ($c) => $this->companyCard($c));
    }

    public function companyShow(Company $company)
    {
        abort_unless($company->status === 'active', 404);
        $company->load('industry', 'locations', 'gallery')->loadCount('followers');
        $jobs = $company->jobs()->published()->latest()->take(10)->get()->map(fn ($j) => $this->jobCard($j));
        $rating = $company->reviews()->where('status', 'approved')->selectRaw('AVG(rating) avg, COUNT(*) cnt')->first();

        $user = auth('sanctum')->user();
        return $this->ok([
            'company' => array_merge($this->companyCard($company), [
                'description' => $company->description,
                'culture' => $company->culture,
                'benefits' => $company->benefits ?? [],
                'social_links' => $company->social_links ?? [],
                'cover_image' => $company->cover_image ? asset('storage/' . $company->cover_image) : null,
                'website' => $company->website,
                'email' => $company->email,
                'phone' => $company->phone,
                'established_year' => $company->established_year,
                'company_size' => $company->company_size,
                'locations' => $company->locations->map(fn ($l) => ['id' => $l->id, 'name' => $l->name, 'address' => $l->address]),
                'gallery' => $company->gallery->map(fn ($g) => [
                    'id' => $g->id,
                    'image' => $g->image ? asset('storage/' . $g->image) : null,
                    'caption' => $g->caption,
                ]),
                'rating' => round((float) $rating->avg, 1),
                'reviews_count' => $rating->cnt,
                'reviews' => $company->reviews()->where('status', 'approved')->with('user:id,name')
                    ->latest()->take(5)->get()
                    ->map(fn ($r) => [
                        'id' => $r->id,
                        'rating' => $r->rating,
                        'title' => $r->title,
                        'review' => $r->review,
                        'pros' => $r->pros,
                        'cons' => $r->cons,
                        'is_anonymous' => (bool) $r->is_anonymous,
                        'author' => $r->is_anonymous ? 'Anonymous' : ($r->user?->name ?? 'User'),
                        'created_at' => $r->created_at?->toDateString(),
                    ]),
                'is_following' => $user ? $user->followedCompanies()->where('companies.id', $company->id)->exists() : false,
            ]),
            'jobs' => $jobs,
        ]);
    }

    public function locations()
    {
        return $this->ok([
            'popular_cities' => City::where('is_popular', true)->where('is_active', true)
                ->with('state:id,name')->orderBy('name')->get(['id', 'name', 'state_id'])
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'state' => $c->state?->name]),
        ]);
    }

    public function masterData()
    {
        return $this->ok([
            'job_types' => JobType::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']),
            'work_modes' => WorkMode::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']),
            'qualifications' => Qualification::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']),
            'experience_levels' => ExperienceLevel::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug', 'min_years', 'max_years']),
            'industries' => Industry::where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug']),
            'countries' => Country::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'states' => State::where('is_active', true)->orderBy('name')->get(['id', 'name', 'country_id']),
            'cities' => City::where('is_active', true)->orderBy('name')->get(['id', 'name', 'state_id']),
        ]);
    }

    public function skills(Request $request)
    {
        return $this->ok(
            Skill::where('is_active', true)
                ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
                ->orderBy('name')->limit(50)->get(['id', 'name'])
        );
    }

    public function plans(Request $request)
    {
        return $this->ok(
            SubscriptionPlan::where('is_active', true)
                ->when($request->filled('target'), fn ($q) => $q->where('target', $request->target))
                ->with('features')->orderBy('price')->get()
                ->map(fn ($p) => [
                    'id' => $p->id, 'name' => $p->name, 'slug' => $p->slug,
                    'price' => (float) $p->price, 'currency' => $p->currency,
                    'duration' => $p->duration_value . ' ' . $p->duration_unit,
                    'target' => $p->target, 'is_featured' => (bool) $p->is_featured,
                    'features' => $p->features->map(fn ($f) => [
                        'key' => $f->feature_key, 'label' => $f->label, 'value' => $f->value,
                    ]),
                ])
        );
    }

    public function page(Page $page)
    {
        abort_unless($page->is_active, 404);
        return $this->ok(['page' => $page->only('title', 'slug', 'content', 'meta_title', 'meta_description')]);
    }

    public function blogs()
    {
        return $this->paginated(
            Blog::published()->latest('published_at')->paginate(10),
            fn ($b) => $b->only('id', 'title', 'slug', 'excerpt', 'cover_image', 'category', 'published_at')
        );
    }

    public function blogShow(Blog $blog)
    {
        abort_unless($blog->status === 'published', 404);
        $blog->increment('views_count');
        return $this->ok(['blog' => $blog]);
    }

    public function faqs()
    {
        return $this->ok(Faq::where('is_active', true)->orderBy('sort_order')->get(['question', 'answer', 'category'])->groupBy('category'));
    }

    public function careerResources()
    {
        return $this->ok(\App\Models\CareerResource::where('is_active', true)->orderBy('sort_order')
            ->get(['id', 'title', 'slug', 'category', 'content'])->groupBy('category'));
    }

    public function contact(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email',
            'phone' => 'nullable|string|max:20',
            'subject' => 'nullable|string|max:200',
            'message' => 'required|string|max:5000',
        ]);
        ContactEnquiry::create($data + ['status' => 'new']);
        return $this->ok(null, 'Message received.');
    }

    public function newsletter(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        NewsletterSubscriber::firstOrCreate(['email' => $request->email], ['is_active' => true]);
        return $this->ok(null, 'Subscribed.');
    }

    private function sectionLimit($sections, string $key, int $default): int
    {
        $config = $sections->firstWhere('key', $key)?->config;
        return (int) ($config['limit'] ?? $default);
    }

    // ── Shared resource formatters ──────────────────────────────────
    public static function jobCard(Job $job): array
    {
        return [
            'id' => $job->id,
            'title' => $job->title,
            'slug' => $job->slug,
            'company' => [
                'id' => $job->company?->id,
                'name' => $job->company?->name,
                'logo' => $job->company?->logo ? asset('storage/' . $job->company->logo) : null,
                'verified' => $job->company?->verification_status === 'verified',
            ],
            'location' => $job->location,
            'job_type' => $job->jobType?->name,
            'work_mode' => $job->workMode?->name,
            'salary' => $job->formatted_salary,
            'experience' => $job->experienceLevel?->name,
            'is_remote' => (bool) $job->is_remote,
            'is_featured' => (bool) $job->is_featured,
            'is_fresher_friendly' => (bool) $job->is_fresher_friendly,
            'is_internship' => (bool) $job->is_internship,
            'skills' => $job->skills->pluck('name')->take(4),
            'posted_at' => $job->published_at?->diffForHumans(),
            'deadline' => $job->application_deadline?->toDateString(),
        ];
    }

    public static function companyCard(Company $company): array
    {
        return [
            'id' => $company->id,
            'name' => $company->name,
            'slug' => $company->slug,
            'logo' => $company->logo ? asset('storage/' . $company->logo) : null,
            'industry' => $company->industry?->name,
            'headquarters' => $company->headquarters,
            'verified' => $company->verification_status === 'verified',
            'is_featured' => (bool) $company->is_featured,
            'jobs_count' => $company->jobs_count ?? $company->jobs()->where('status', 'active')->count(),
            'followers_count' => $company->followers_count ?? $company->followers()->count(),
        ];
    }
}
