<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Resume;
use App\Models\ResumeTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ResumeManagementController extends Controller
{
    public function resumes(Request $request)
    {
        $resumes = Resume::with(['user', 'template'])
            ->when($request->filled('q'), fn ($q) => $q->whereHas('user',
                fn ($u) => $u->where('name', 'like', '%' . $request->q . '%')->orWhere('email', 'like', '%' . $request->q . '%')))
            ->latest()->paginate(15)->withQueryString();

        $stats = [
            'total' => Resume::count(),
            'primary' => Resume::where('is_primary', true)->count(),
            'downloads' => \App\Models\ResumeDownload::count(),
        ];

        return view('admin.resumes.index', compact('resumes', 'stats'));
    }

    public function templates()
    {
        $templates = ResumeTemplate::withCount('resumes')->orderBy('sort_order')->get();
        return view('admin.resumes.templates', compact('templates'));
    }

    public function storeTemplate(Request $request)
    {
        $data = $this->validatedTemplate($request);
        if ($request->hasFile('thumbnail')) {
            $data['preview_image'] = $request->file('thumbnail')->store('resume-thumbs', 'public');
        }
        unset($data['thumbnail']);
        ResumeTemplate::create($data + ['slug' => Str::slug($data['name'])]);
        return back()->with('success', 'Template added.');
    }

    public function updateTemplate(Request $request, ResumeTemplate $template)
    {
        $data = $this->validatedTemplate($request);
        if ($request->hasFile('thumbnail')) {
            $data['preview_image'] = $request->file('thumbnail')->store('resume-thumbs', 'public');
        }
        unset($data['thumbnail']);
        $template->update($data + ['slug' => Str::slug($data['name'])]);
        return back()->with('success', 'Template updated.');
    }

    public function toggleTemplate(ResumeTemplate $template)
    {
        $template->update(['is_active' => !$template->is_active]);
        return back()->with('success', 'Template ' . ($template->is_active ? 'enabled' : 'disabled') . '.');
    }

    public function destroyTemplate(ResumeTemplate $template)
    {
        $template->delete();
        return back()->with('success', 'Template deleted.');
    }

    public function settings()
    {
        return view('admin.resumes.settings');
    }

    private function validatedTemplate(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'category' => 'nullable|string|max:50',
            'is_premium' => 'boolean',
            'is_ats_friendly' => 'boolean',
            'sort_order' => 'nullable|integer',
            'thumbnail' => 'nullable|image|max:1024',
        ]);
    }
}
