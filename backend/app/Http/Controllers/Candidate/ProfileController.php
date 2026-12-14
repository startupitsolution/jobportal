<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    private function profile()
    {
        return auth()->user()->candidateProfile()->firstOrCreate([]);
    }

    public function show()
    {
        $user = auth()->user();
        $profile = $this->profile();
        $profile->load([
            'experiences', 'educations', 'skills', 'projects', 'certifications', 'languages', 'documents',
        ]);

        $profile->recalculateCompletion();

        return view('candidate.profile.show', compact('user', 'profile'));
    }

    public function edit()
    {
        $user = auth()->user();
        $profile = $this->profile();
        $profile->load(['experiences', 'educations', 'skills']);
        $skills = Skill::where('is_active', true)->orderBy('name')->get();

        return view('candidate.profile.edit', compact('user', 'profile', 'skills'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'headline' => 'nullable|string|max:150',
            'about' => 'nullable|string|max:5000',
            'date_of_birth' => 'nullable|date|before:today',
            'gender' => 'nullable|in:male,female,other',
            'current_location' => 'nullable|string|max:150',
            'hometown' => 'nullable|string|max:150',
            'total_experience_years' => 'nullable|integer|min:0|max:50',
            'current_salary' => 'nullable|numeric|min:0',
            'expected_salary' => 'nullable|numeric|min:0',
            'notice_period' => 'nullable|string|max:50',
            'preferred_work_mode' => 'nullable|in:on-site,remote,hybrid',
            'linkedin_url' => 'nullable|url|max:255',
            'github_url' => 'nullable|url|max:255',
            'portfolio_url' => 'nullable|url|max:255',
        ]);

        $profile = auth()->user()->candidateProfile()->firstOrCreate([]);
        $profile->update($data);
        $profile->recalculateCompletion();

        return back()->with('success', 'Profile updated.');
    }

    public function updateAvatar(Request $request)
    {
        $request->validate(['avatar' => 'required|image|max:2048']);
        $path = $request->file('avatar')->store('avatars', 'public');
        auth()->user()->update(['avatar' => $path]);
        return back()->with('success', 'Photo updated.');
    }

    public function addExperience(Request $request)
    {
        $data = $request->validate([
            'job_title' => 'required|string|max:150',
            'company_name' => 'required|string|max:150',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_current' => 'boolean',
            'description' => 'nullable|string|max:3000',
        ]);

        $this->profile()->experiences()->create($data);
        $this->profile()->recalculateCompletion();
        return back()->with('success', 'Experience added.');
    }

    public function deleteExperience(int $id)
    {
        $this->profile()->experiences()->where('id', $id)->delete();
        $this->profile()->recalculateCompletion();
        return back()->with('success', 'Experience removed.');
    }

    public function addEducation(Request $request)
    {
        $data = $request->validate([
            'degree' => 'required|string|max:150',
            'institution' => 'required|string|max:150',
            'field_of_study' => 'nullable|string|max:150',
            'start_year' => 'nullable|integer|min:1950|max:' . (date('Y') + 5),
            'end_year' => 'nullable|integer|min:1950|max:' . (date('Y') + 10),
            'grade' => 'nullable|string|max:50',
        ]);

        $this->profile()->educations()->create($data);
        $this->profile()->recalculateCompletion();
        return back()->with('success', 'Education added.');
    }

    public function deleteEducation(int $id)
    {
        $this->profile()->educations()->where('id', $id)->delete();
        $this->profile()->recalculateCompletion();
        return back()->with('success', 'Education removed.');
    }

    public function updateSkills(Request $request)
    {
        $data = $request->validate([
            'skills' => 'required|array',
            'skills.*.id' => 'required|exists:skills,id',
            'skills.*.proficiency' => 'nullable|in:beginner,intermediate,advanced,expert',
        ]);

        $sync = collect($data['skills'])->mapWithKeys(fn ($s) => [
            $s['id'] => ['proficiency' => $s['proficiency'] ?? 'intermediate'],
        ]);

        $this->profile()->skills()->sync($sync);
        $this->profile()->recalculateCompletion();
        return back()->with('success', 'Skills updated.');
    }

    public function addProject(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:3000',
            'url' => 'nullable|url|max:255',
            'technologies' => 'nullable|string|max:255',
        ]);
        $this->profile()->projects()->create($data);
        return back()->with('success', 'Project added.');
    }

    public function addCertification(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'issuing_organization' => 'nullable|string|max:150',
            'issue_date' => 'nullable|date',
            'credential_url' => 'nullable|url|max:255',
        ]);
        $this->profile()->certifications()->create($data);
        return back()->with('success', 'Certification added.');
    }

    public function updatePrivacy(Request $request)
    {
        $data = $request->validate([
            'profile_visibility' => 'required|in:public,registered,private',
            'hide_contact_info' => 'boolean',
            'hide_current_company' => 'boolean',
            'searchable' => 'boolean',
        ]);
        $this->profile()->update($data);
        return back()->with('success', 'Privacy settings updated.');
    }
}
