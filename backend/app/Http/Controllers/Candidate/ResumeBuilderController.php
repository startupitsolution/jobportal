<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Models\Resume;
use App\Models\ResumeTemplate;
use App\Services\ResumeBuilderService;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;

class ResumeBuilderController extends Controller
{
    public function __construct(
        private ResumeBuilderService $builder,
        private SubscriptionService $subscription,
    ) {}

    public function index()
    {
        $resumes = auth()->user()->resumes()->with('template')->latest()->get();
        return view('candidate.resume-builder.index', compact('resumes'));
    }

    public function templates()
    {
        $templates = ResumeTemplate::where('is_active', true)->orderBy('sort_order')->get();
        $hasPremium = $this->subscription->hasFeature(auth()->user(), 'resume_templates_premium');

        return view('candidate.resume-builder.templates', compact('templates', 'hasPremium'));
    }

    public function create(ResumeTemplate $template)
    {
        abort_unless($template->is_active, 404);

        if ($template->is_premium && !$this->subscription->hasFeature(auth()->user(), 'resume_templates_premium')) {
            return redirect()->route('pricing')->with('error', 'This template requires a Premium plan.');
        }

        $resume = $this->builder->createFromTemplate(auth()->user(), $template);
        return redirect()->route('candidate.resume-builder.edit', $resume);
    }

    public function edit(Resume $resume)
    {
        abort_unless($resume->user_id === auth()->id(), 403);
        $resume->load(['sections', 'template']);

        return view('candidate.resume-builder.edit', compact('resume'));
    }

    public function update(Request $request, Resume $resume)
    {
        abort_unless($resume->user_id === auth()->id(), 403);

        $data = $request->validate([
            'title' => 'required|string|max:150',
            'content' => 'required|array',
            'theme' => 'nullable|array',
        ]);

        $this->builder->updateContent($resume, $data['content'], $data['theme'] ?? []);
        $resume->update(['title' => $data['title'], 'is_draft' => $request->boolean('is_draft', true)]);

        return response()->json(['success' => true, 'message' => 'Resume saved.']);
    }

    public function preview(Resume $resume)
    {
        abort_unless($resume->user_id === auth()->id(), 403);
        return view('candidate.resume-builder.preview', ['html' => $this->builder->renderHtml($resume)]);
    }

    public function download(Resume $resume)
    {
        abort_unless($resume->user_id === auth()->id(), 403);

        $remaining = $this->subscription->remaining(auth()->user(), 'resume_downloads');
        if ($remaining !== null && $remaining <= 0) {
            return back()->with('error', 'Download limit reached. Upgrade to Premium for unlimited downloads.');
        }

        $this->subscription->recordUsage(auth()->user(), 'resume_downloads');
        $resume->downloads()->create(['user_id' => auth()->id()]);

        $html = $this->builder->renderHtml($resume);
        $pdf = app(\App\Services\PdfService::class)->fromHtml($html, $resume->title . '.pdf');

        return $pdf;
    }

    public function duplicate(Resume $resume)
    {
        abort_unless($resume->user_id === auth()->id(), 403);
        $copy = $this->builder->duplicate($resume);
        return redirect()->route('candidate.resume-builder.edit', $copy)->with('success', 'Resume duplicated.');
    }

    public function setPrimary(Resume $resume)
    {
        abort_unless($resume->user_id === auth()->id(), 403);
        auth()->user()->resumes()->update(['is_primary' => false]);
        $resume->update(['is_primary' => true]);
        return back()->with('success', 'Primary resume updated.');
    }

    public function destroy(Resume $resume)
    {
        abort_unless($resume->user_id === auth()->id(), 403);
        $resume->delete();
        return redirect()->route('candidate.resume-builder.index')->with('success', 'Resume deleted.');
    }
}
