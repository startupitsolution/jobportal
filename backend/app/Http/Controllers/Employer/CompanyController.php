<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\Industry;
use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CompanyController extends Controller
{
    public function __construct(private DocumentService $docs) {}

    public function show()
    {
        $company = $this->company()->load(['industry', 'gallery', 'locations', 'documents', 'members.user']);
        return view('employer.company.show', compact('company'));
    }

    public function edit()
    {
        $company = $this->company();
        $industries = Industry::where('is_active', true)->orderBy('name')->get();
        return view('employer.company.edit', compact('company', 'industries'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'industry_id' => 'nullable|exists:industries,id',
            'description' => 'nullable|string|max:8000',
            'website' => 'nullable|url|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
            'company_size' => 'nullable|string|max:30',
            'established_year' => 'nullable|integer|min:1900|max:' . date('Y'),
            'headquarters' => 'nullable|string|max:150',
            'culture' => 'nullable|string|max:8000',
            'benefits' => 'nullable|string|max:4000',
            'linkedin_url' => 'nullable|url|max:255',
            'facebook_url' => 'nullable|url|max:255',
            'twitter_url' => 'nullable|url|max:255',
            'instagram_url' => 'nullable|url|max:255',
            'youtube_url' => 'nullable|url|max:255',
            'gst_number' => 'nullable|string|max:30',
            'registration_number' => 'nullable|string|max:50',
        ]);

        // Social links → JSON column
        $data['social_links'] = array_filter([
            'linkedin' => $data['linkedin_url'] ?? null,
            'facebook' => $data['facebook_url'] ?? null,
            'twitter'  => $data['twitter_url'] ?? null,
            'instagram'=> $data['instagram_url'] ?? null,
            'youtube'  => $data['youtube_url'] ?? null,
        ]);
        unset($data['linkedin_url'], $data['facebook_url'], $data['twitter_url'], $data['instagram_url'], $data['youtube_url']);

        // Benefits → JSON array (one per line)
        if (isset($data['benefits'])) {
            $data['benefits'] = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $data['benefits']))));
        }

        $company = $this->company();
        $company->update($data + ['slug' => Str::slug($data['name'])]);

        return back()->with('success', 'Company profile updated.');
    }

    public function updateLogo(Request $request)
    {
        $request->validate(['logo' => 'required|image|max:' . (int) \App\Models\Setting::get('max_logo_upload_mb', 2) * 1024]);
        $company = $this->company();
        $this->docs->deletePublic($company->logo);
        $company->update(['logo' => $this->docs->storePublic($request->file('logo'), 'company-logos')]);
        return back()->with('success', 'Logo updated.');
    }

    public function updateCover(Request $request)
    {
        $request->validate(['cover' => 'required|image|max:5120']);
        $company = $this->company();
        $this->docs->deletePublic($company->cover_image);
        $company->update(['cover_image' => $this->docs->storePublic($request->file('cover'), 'company-covers')]);
        return back()->with('success', 'Cover image updated.');
    }

    public function addGalleryImage(Request $request)
    {
        $request->validate(['image' => 'required|image|max:5120', 'caption' => 'nullable|string|max:150']);
        $company = $this->company();
        $company->gallery()->create([
            'image' => $this->docs->storePublic($request->file('image'), 'company-gallery'),
            'caption' => $request->caption,
        ]);
        return back()->with('success', 'Image added to gallery.');
    }

    public function deleteGalleryImage(\App\Models\CompanyGallery $gallery)
    {
        abort_unless($gallery->company_id === $this->company()->id, 403);
        $this->docs->deletePublic($gallery->image);
        $gallery->delete();
        return back()->with('success', 'Image removed.');
    }

    public function verification()
    {
        $company = $this->company()->load('verification', 'documents');
        return view('employer.company.verification', compact('company'));
    }

    public function submitVerification(Request $request)
    {
        $data = $request->validate([
            'registration_number' => 'required|string|max:50',
            'gst_number' => 'nullable|string|max:30',
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'document_type' => 'required|in:registration,gst,id_proof,other',
        ]);

        $company = $this->company();
        $company->update([
            'registration_number' => $data['registration_number'],
            'gst_number' => $data['gst_number'] ?? null,
        ]);

        $doc = $this->docs->storeCompanyDocument($company->id, $request->file('document'), $data['document_type'], ucwords(str_replace('_', ' ', $data['document_type'])));

        $company->verification()->updateOrCreate(
            ['company_id' => $company->id],
            ['status' => 'pending', 'submitted_at' => now(), 'company_document_id' => $doc->id]
        );
        $company->update(['verification_status' => 'pending']);

        return back()->with('success', 'Verification submitted. Our team will review it shortly.');
    }

    private function company(): \App\Models\Company
    {
        $company = auth()->user()->company();
        abort_unless($company, 404, 'No company is associated with your account.');
        return $company;
    }
}
