<?php

namespace App\Services;

use App\Models\Resume;
use App\Models\ResumeTemplate;
use App\Models\User;

class ResumeBuilderService
{
    /**
     * Create a new resume pre-filled from the candidate's profile.
     */
    public function createFromTemplate(User $user, ResumeTemplate $template): Resume
    {
        $profile = $user->candidateProfile;

        $content = [
            'personal' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'headline' => $profile?->headline,
                'location' => $profile?->current_location,
                'linkedin' => $profile?->linkedin_url,
                'portfolio' => $profile?->portfolio_url,
            ],
            'summary' => $profile?->about ?? '',
            'experience' => $profile?->experiences->map(fn ($e) => [
                'title' => $e->job_title,
                'company' => $e->company_name,
                'start' => $e->start_date?->format('M Y'),
                'end' => $e->is_current ? 'Present' : $e->end_date?->format('M Y'),
                'description' => $e->description,
            ])->values()->toArray() ?? [],
            'education' => $profile?->educations->map(fn ($e) => [
                'degree' => $e->degree,
                'institution' => $e->institution,
                'field' => $e->field_of_study,
                'year' => $e->end_year,
                'grade' => $e->grade,
            ])->values()->toArray() ?? [],
            'skills' => $profile?->skills->pluck('name')->toArray() ?? [],
            'projects' => $profile?->projects->map(fn ($p) => [
                'title' => $p->title,
                'description' => $p->description,
                'url' => $p->url,
            ])->values()->toArray() ?? [],
            'certifications' => $profile?->certifications->map(fn ($c) => [
                'name' => $c->name,
                'organization' => $c->issuing_organization,
                'year' => $c->issue_date?->format('Y'),
            ])->values()->toArray() ?? [],
        ];

        $resume = Resume::create([
            'user_id' => $user->id,
            'resume_template_id' => $template->id,
            'title' => $user->name . ' - Resume',
            'content' => $content,
            'layout_config' => ['theme' => ['primary' => '#7138E8', 'accent' => '#3155EF']],
            'accent_color' => '#3155EF',
            'is_draft' => true,
            'is_primary' => !Resume::where('user_id', $user->id)->exists(),
        ]);

        $this->snapshot($resume);
        return $resume;
    }

    /**
     * Update resume content + sections, snapshotting a new version.
     */
    public function updateContent(Resume $resume, array $content, array $theme = []): void
    {
        $layout = $resume->layout_config ?? [];
        if ($theme) {
            $layout['theme'] = array_merge($layout['theme'] ?? [], $theme);
        }
        $resume->update([
            'content' => $content,
            'layout_config' => $layout,
        ]);
        $this->snapshot($resume);
    }

    public function duplicate(Resume $resume): Resume
    {
        $copy = $resume->replicate(['is_primary', 'version']);
        $copy->title = $resume->title . ' (Copy)';
        $copy->is_primary = false;
        $copy->save();

        foreach ($resume->sections as $section) {
            $copy->sections()->create($section->only(['section_key', 'title', 'content', 'sort_order', 'is_visible']));
        }

        return $copy;
    }

    /**
     * Render resume to HTML using the blade view for its template.
     */
    public function renderHtml(Resume $resume): string
    {
        $templateKey = $resume->template?->slug ?? 'modern';
        $view = view()->exists("resume-templates.{$templateKey}")
            ? "resume-templates.{$templateKey}"
            : 'resume-templates.modern';

        $theme = $resume->layout_config['theme']
            ?? ['primary' => '#7138E8', 'accent' => $resume->accent_color ?? '#3155EF'];

        return view($view, [
            'resume' => $resume,
            'data' => $resume->content ?? [],
            'theme' => $theme,
        ])->render();
    }

    private function snapshot(Resume $resume): void
    {
        $resume->versions()->create([
            'version_number' => ($resume->versions()->max('version_number') ?? 0) + 1,
            'content' => $resume->content,
            'created_via' => 'manual',
        ]);
    }
}
