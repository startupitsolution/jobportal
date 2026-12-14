<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyReview;
use App\Models\ExperienceLevel;
use App\Models\Industry;
use App\Models\JobType;
use App\Models\WorkMode;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $companies = Company::query()
            ->where('status', 'active')
            ->withCount(['jobs' => fn ($q) => $q->where('status', 'active')])
            ->with('industry')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
            ->when($request->filled('industry'), fn ($q) => $q->whereHas('industry', fn ($i) => $i->where('id', $request->industry)->orWhere('slug', $request->industry)))
            ->when($request->filled('size'), fn ($q) => $q->where('company_size', $request->size))
            ->when($request->boolean('verified'), fn ($q) => $q->where('verification_status', 'verified'))
            ->when($request->filled('location'), fn ($q) => $q->where('headquarters', 'like', '%' . $request->location . '%'))
            ->orderByDesc('is_featured')
            ->orderByDesc('jobs_count')
            ->paginate(12)
            ->withQueryString();

        $industries = Industry::where('is_active', true)
            ->withCount(['companies' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('name')->get();
        $topIndustries = $industries->where('companies_count', '>', 0)
            ->sortByDesc('companies_count')->take(6)->values();

        return view('website.companies.index', compact('companies', 'industries', 'topIndustries'));
    }

    public function show(Request $request, Company $company)
    {
        abort_unless($company->status === 'active' || auth()->user()?->isAdmin(), 404);

        $company->load(['industry', 'gallery', 'locations']);
        $company->incrementFollowersMetric();

        // ── Jobs with search / filter / sort ──────────────────────
        $jobsQuery = $company->jobs()
            ->with(['jobType', 'workMode', 'experienceLevel', 'city', 'skills', 'company'])
            ->published()
            ->when($request->filled('jq'), function ($q) use ($request) {
                $term = '%' . $request->jq . '%';
                $q->where(fn ($w) => $w->where('title', 'like', $term)
                    ->orWhereHas('skills', fn ($s) => $s->where('name', 'like', $term)));
            })
            ->when($request->filled('work_mode'), fn ($q) => $q->where('work_mode_id', $request->work_mode))
            ->when($request->filled('job_type'), fn ($q) => $q->where('job_type_id', $request->job_type))
            ->when($request->filled('experience'), fn ($q) => $q->where('experience_level_id', $request->experience))
            ->when($request->boolean('remote'), fn ($q) => $q->where('is_remote', true))
            ->when($request->filled('sort') && $request->sort === 'oldest',
                fn ($q) => $q->oldest('published_at'),
                fn ($q) => $q->latest('published_at'));

        $activeJobs = (clone $jobsQuery)->paginate(8, ['*'], 'jobs_page')->withQueryString();
        $totalJobs = $company->jobs()->published()->count();

        $jobTypeOptions = JobType::whereIn('id', $company->jobs()->published()->whereNotNull('job_type_id')->select('job_type_id')->distinct())->orderBy('name')->get();
        $workModeOptions = WorkMode::whereIn('id', $company->jobs()->published()->whereNotNull('work_mode_id')->select('work_mode_id')->distinct())->orderBy('name')->get();
        $expOptions = ExperienceLevel::whereIn('id', $company->jobs()->published()->whereNotNull('experience_level_id')->select('experience_level_id')->distinct())->orderBy('sort_order')->get();

        // ── Reviews ──────────────────────────────────────────────
        $reviews = $company->reviews()->where('status', 'approved')
            ->with('user:id,name,avatar')->latest()->paginate(5, ['*'], 'reviews_page')->withQueryString();

        $ratingRow = $company->reviews()->where('status', 'approved')
            ->selectRaw('AVG(rating) avg, COUNT(*) cnt')->first();
        $rating = [
            'avg' => (float) ($ratingRow->avg ?? 0),
            'cnt' => (int) ($ratingRow->cnt ?? 0),
        ];
        $ratingDist = $company->reviews()->where('status', 'approved')
            ->selectRaw('rating, COUNT(*) cnt')->groupBy('rating')->pluck('cnt', 'rating');

        $isFollowing = auth()->check() && auth()->user()->followedCompanies()->where('companies.id', $company->id)->exists();
        $savedJobIds = auth()->check()
            ? auth()->user()->savedJobs()->where('company_id', $company->id)->pluck('jobs.id')->all()
            : [];

        // ── Related companies (same industry first) ──────────────
        $relatedCompanies = Company::where('status', 'active')
            ->where('id', '!=', $company->id)
            ->when($company->industry_id, fn ($q) => $q->orderByRaw('industry_id = ? desc', [$company->industry_id]))
            ->withCount(['jobs' => fn ($q) => $q->where('status', 'active')])
            ->with('industry')
            ->orderByDesc('jobs_count')
            ->take(3)
            ->get();

        $benefits = is_array($company->benefits) ? $company->benefits : (json_decode($company->benefits ?? '[]', true) ?: []);
        $socialLinks = is_array($company->social_links) ? $company->social_links : (json_decode($company->social_links ?? '[]', true) ?: []);

        return view('website.companies.show', compact(
            'company', 'activeJobs', 'totalJobs', 'jobTypeOptions', 'workModeOptions', 'expOptions',
            'reviews', 'rating', 'ratingDist', 'isFollowing', 'savedJobIds', 'relatedCompanies',
            'benefits', 'socialLinks'
        ));
    }

    public function reviews(Company $company)
    {
        $reviews = $company->reviews()->where('status', 'approved')
            ->with('user:id,name,avatar')->latest()->paginate(10);

        $ratingRow = $company->reviews()->where('status', 'approved')
            ->selectRaw('AVG(rating) avg, COUNT(*) cnt')->first();
        $rating = [
            'avg' => (float) ($ratingRow->avg ?? 0),
            'cnt' => (int) ($ratingRow->cnt ?? 0),
        ];
        $ratingDist = $company->reviews()->where('status', 'approved')
            ->selectRaw('rating, COUNT(*) cnt')->groupBy('rating')->pluck('cnt', 'rating');

        return view('website.companies.reviews', compact('company', 'reviews', 'rating', 'ratingDist'));
    }

    public function follow(Company $company)
    {
        $user = auth()->user();
        abort_unless($user && $user->isCandidate(), 403);

        $exists = $user->followedCompanies()->where('companies.id', $company->id)->exists();
        if ($exists) {
            $user->followedCompanies()->detach($company->id);
            return response()->json(['success' => true, 'following' => false, 'message' => 'Unfollowed ' . $company->name]);
        }

        $user->followedCompanies()->attach($company->id);
        return response()->json(['success' => true, 'following' => true, 'message' => 'Following ' . $company->name]);
    }

    public function submitReview(Request $request, Company $company)
    {
        $user = $request->user();
        abort_unless($user && $user->isCandidate(), 403);

        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'required|string|max:150',
            'review' => 'required|string|max:3000',
            'pros' => 'nullable|string|max:1000',
            'cons' => 'nullable|string|max:1000',
            'is_anonymous' => 'boolean',
        ]);

        CompanyReview::updateOrCreate(
            ['company_id' => $company->id, 'user_id' => $user->id],
            $data + ['status' => 'pending']
        );

        return back()->with('success', 'Review submitted. It will appear after moderation.');
    }
}
