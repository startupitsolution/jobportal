<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyReview;
use App\Models\Industry;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $companies = Company::with(['industry', 'owner.user'])
            ->withCount('jobs', 'members')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('verification'), fn ($q) => $q->where('verification_status', $request->verification))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.companies.index', compact('companies'));
    }

    public function create()
    {
        return view('admin.companies.form', [
            'company' => new Company(),
            'industries' => Industry::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $company = Company::create($data + [
            'slug' => Str::slug($data['name']) . '-' . Str::random(4),
            'status' => 'active',
        ]);
        return redirect()->route('admin.companies.show', $company)->with('success', 'Company created.');
    }

    public function show(Company $company)
    {
        $company->load(['industry', 'members.user', 'documents', 'verification', 'locations', 'gallery']);
        $jobs = $company->jobs()->withCount('applications')->latest()->take(10)->get();
        $reviews = $company->reviews()->with('user')->latest()->take(10)->get();

        return view('admin.companies.show', compact('company', 'jobs', 'reviews'));
    }

    public function edit(Company $company)
    {
        return view('admin.companies.form', [
            'company' => $company,
            'industries' => Industry::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Company $company)
    {
        $company->update($this->validated($request));
        return redirect()->route('admin.companies.show', $company)->with('success', 'Company updated.');
    }

    public function verifyCompany(Company $company)
    {
        $company->update(['verification_status' => 'verified', 'verified_at' => now()]);
        $company->verification()?->update(['status' => 'approved', 'reviewed_at' => now(), 'reviewed_by' => auth()->id()]);
        return back()->with('success', 'Company verified.');
    }

    public function verify(\App\Models\User $user)
    {
        $company = $user->company();
        abort_unless($company, 404);
        return $this->verifyCompany($company);
    }

    public function rejectVerification(Request $request, Company $company)
    {
        $request->validate(['reason' => 'required|string|max:500']);
        $company->update(['verification_status' => 'rejected']);
        $company->verification()?->update([
            'status' => 'rejected',
            'rejection_reason' => $request->reason,
            'reviewed_at' => now(),
            'reviewed_by' => auth()->id(),
        ]);
        return back()->with('success', 'Verification rejected.');
    }

    public function toggleFeature(Company $company)
    {
        $company->update(['is_featured' => !$company->is_featured]);
        return back()->with('success', 'Featured flag updated.');
    }

    public function updateStatus(Request $request, Company $company)
    {
        $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);
        $company->update(['status' => $request->status]);
        return back()->with('success', 'Company status updated.');
    }

    public function destroy(Company $company)
    {
        $company->delete();
        return redirect()->route('admin.companies.index')->with('success', 'Company deleted.');
    }

    public function reviews(Request $request)
    {
        $reviews = CompanyReview::with(['company', 'user'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()->paginate(15)->withQueryString();
        return view('admin.companies.reviews', compact('reviews'));
    }

    public function moderateReview(Request $request, CompanyReview $review)
    {
        $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])]]);
        $review->update(['status' => $request->status]);
        return back()->with('success', 'Review ' . $request->status . '.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:200',
            'industry_id' => 'nullable|exists:industries,id',
            'description' => 'nullable|string|max:8000',
            'website' => 'nullable|url|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
            'company_size' => 'nullable|string|max:30',
            'established_year' => 'nullable|integer|min:1900|max:' . date('Y'),
            'headquarters' => 'nullable|string|max:150',
        ]);
    }
}
