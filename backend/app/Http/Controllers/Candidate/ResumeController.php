<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Models\CandidateDocument;
use App\Services\DocumentService;
use Illuminate\Http\Request;

class ResumeController extends Controller
{
    public function __construct(private DocumentService $docs) {}

    public function index()
    {
        $user = auth()->user();
        $documents = $user->candidateProfile?->documents()->orderByDesc('is_primary')->latest()->get() ?? collect();
        $resumes = $user->resumes()->with('template')->latest()->get();
        $maxMb = (int) \App\Models\Setting::get('max_resume_upload_mb', 5);

        return view('candidate.resumes.index', compact('documents', 'resumes', 'maxMb'));
    }

    public function upload(Request $request)
    {
        $maxKb = (int) \App\Models\Setting::get('max_resume_upload_mb', 5) * 1024;
        $request->validate([
            'document' => "required|file|mimes:pdf,doc,docx|max:{$maxKb}",
            'title' => 'nullable|string|max:150',
        ]);

        $doc = $this->docs->storeCandidateDocument($request->user(), $request->file('document'), 'resume');
        if ($request->filled('title')) $doc->update(['title' => $request->title]);

        // First document becomes primary automatically
        if ($request->user()->candidateProfile->documents()->where('type', 'resume')->count() === 1) {
            $doc->update(['is_primary' => true]);
        }

        return back()->with('success', 'Resume uploaded.');
    }

    public function download(CandidateDocument $document)
    {
        abort_unless($document->profile->user_id === auth()->id(), 403);
        return $this->docs->downloadPrivate($document->file_path, $document->file_name);
    }

    public function setPrimary(CandidateDocument $document)
    {
        abort_unless($document->profile->user_id === auth()->id(), 403);
        $document->profile->documents()->where('type', 'resume')->update(['is_primary' => false]);
        $document->update(['is_primary' => true]);
        return back()->with('success', 'Primary resume set.');
    }

    public function deleteDocument(CandidateDocument $document)
    {
        abort_unless($document->profile->user_id === auth()->id(), 403);
        $this->docs->deletePrivate($document->file_path);
        $document->delete();
        return back()->with('success', 'Document deleted.');
    }
}
