@extends('layouts.dashboard')
@section('title', 'Edit Profile')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'Edit Profile')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('candidate.profile') }}">Profile</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@push('styles')
<style>.min-w-0{min-width:0}</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Edit Profile</h4>
        <p class="text-muted mb-0">Keep your information up to date for better matches.</p>
    </div>
    <a href="{{ route('candidate.profile') }}" class="btn btn-outline-secondary"><i class="bi bi-eye me-1"></i>View Profile</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Avatar --}}
        <div class="card mb-4"><div class="card-body d-flex flex-wrap align-items-center gap-4">
            <div class="profile-avatar-lg d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0"
                 style="{{ $user->avatar ? '' : 'background:linear-gradient(135deg,#7138ED,#2447F5);color:#fff;font-size:1.8rem;font-weight:800' }}">
                @if($user->avatar)<img src="{{ asset('storage/'.$user->avatar) }}" alt="{{ $user->name }}" class="w-100 h-100" style="object-fit:cover">@else{{ strtoupper(substr($user->name, 0, 1)) }}@endif
            </div>
            <div class="flex-grow-1" style="min-width:220px">
                <h6 class="mb-1">Profile Photo</h6>
                <p class="text-muted small mb-2">JPG or PNG, max 2MB.</p>
                <form method="POST" action="{{ route('candidate.profile.avatar') }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2">
                    @csrf
                    <input type="file" name="avatar" class="form-control" style="max-width:320px" accept="image/*" required>
                    <button class="btn btn-primary"><i class="bi bi-upload me-1"></i>Upload</button>
                </form>
            </div>
        </div></div>

        {{-- Basic info --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title mb-1"><i class="bi bi-person me-2 text-primary"></i>Basic Information</h6>
            <p class="text-muted small mb-3">This is what employers see first.</p>
            <form method="POST" action="{{ route('candidate.profile.update') }}">
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Headline</label><input name="headline" class="form-control" value="{{ old('headline', $profile->headline) }}" placeholder="e.g. Senior PHP Developer" maxlength="150"></div>
                    <div class="col-md-6"><label class="form-label">Current Location</label><input name="current_location" class="form-control" value="{{ old('current_location', $profile->current_location) }}" placeholder="City, State" maxlength="150"></div>
                    <div class="col-12"><label class="form-label">About</label><textarea name="about" class="form-control" rows="4" placeholder="Brief professional summary" maxlength="5000">{{ old('about', $profile->about) }}</textarea></div>
                    <div class="col-md-4"><label class="form-label">Date of Birth</label><input type="date" name="date_of_birth" class="form-control" value="{{ old('date_of_birth', isset($profile->date_of_birth) ? \Carbon\Carbon::parse($profile->date_of_birth)->toDateString() : '') }}"></div>
                    <div class="col-md-4"><label class="form-label">Gender</label><select name="gender" class="form-select"><option value="">Prefer not to say</option><option value="male" {{ old('gender', $profile->gender ?? '') === 'male' ? 'selected' : '' }}>Male</option><option value="female" {{ old('gender', $profile->gender ?? '') === 'female' ? 'selected' : '' }}>Female</option><option value="other" {{ old('gender', $profile->gender ?? '') === 'other' ? 'selected' : '' }}>Other</option></select></div>
                    <div class="col-md-4"><label class="form-label">Hometown</label><input name="hometown" class="form-control" value="{{ old('hometown', $profile->hometown ?? '') }}" placeholder="City" maxlength="150"></div>
                    <div class="col-md-4"><label class="form-label">Experience (years)</label><input type="number" name="total_experience_years" class="form-control" value="{{ old('total_experience_years', $profile->total_experience_years) }}" min="0" max="50"></div>
                    <div class="col-md-4"><label class="form-label">Current Salary (Rs./yr)</label><input type="number" name="current_salary" class="form-control" value="{{ old('current_salary', $profile->current_salary) }}" min="0"></div>
                    <div class="col-md-4"><label class="form-label">Expected Salary (Rs./yr)</label><input type="number" name="expected_salary" class="form-control" value="{{ old('expected_salary', $profile->expected_salary) }}" min="0"></div>
                    <div class="col-md-4"><label class="form-label">Notice Period</label><select name="notice_period" class="form-select"><option value="">Select</option>@foreach(['Immediate', '15 days', '1 month', '2 months', '3 months', '3+ months'] as $np)<option value="{{ $np }}" {{ old('notice_period', $profile->notice_period) === $np ? 'selected' : '' }}>{{ $np }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label">Preferred Work Mode</label><select name="preferred_work_mode" class="form-select"><option value="">Any</option><option value="on-site" {{ old('preferred_work_mode', $profile->preferred_work_mode) === 'on-site' ? 'selected' : '' }}>On-site</option><option value="remote" {{ old('preferred_work_mode', $profile->preferred_work_mode) === 'remote' ? 'selected' : '' }}>Remote</option><option value="hybrid" {{ old('preferred_work_mode', $profile->preferred_work_mode) === 'hybrid' ? 'selected' : '' }}>Hybrid</option></select></div>
                    <div class="col-md-4"><label class="form-label">Portfolio URL</label><input type="url" name="portfolio_url" class="form-control" value="{{ old('portfolio_url', $profile->portfolio_url) }}" placeholder="https://"></div>
                    <div class="col-md-4"><label class="form-label">LinkedIn URL</label><input type="url" name="linkedin_url" class="form-control" value="{{ old('linkedin_url', $profile->linkedin_url) }}" placeholder="https://linkedin.com/in/you"></div>
                    <div class="col-md-4"><label class="form-label">GitHub URL</label><input type="url" name="github_url" class="form-control" value="{{ old('github_url', $profile->github_url) }}" placeholder="https://github.com/you"></div>
                    <div class="col-12"><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Changes</button></div>
                </div>
            </form>
        </div></div>

        {{-- Experience --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0"><i class="bi bi-briefcase me-2 text-primary"></i>Work Experience</h6>
                <span class="badge badge-soft-secondary">{{ $profile->experiences->count() }}</span>
            </div>
            @forelse($profile->experiences as $exp)
            <div class="list-item d-flex justify-content-between align-items-center gap-2">
                <div class="min-w-0">
                    <strong>{{ $exp->job_title }}</strong> at {{ $exp->company_name }}
                    <div class="text-muted small">{{ $exp->start_date?->format('M Y') }} — {{ $exp->is_current ? 'Present' : ($exp->end_date?->format('M Y') ?? '') }}</div>
                </div>
                <form method="POST" action="{{ route('candidate.profile.experience.destroy', $exp->id) }}" onsubmit="return confirm('Remove this experience?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button></form>
            </div>
            @empty<p class="text-muted small">No experience added yet.</p>@endforelse
            <hr>
            <form method="POST" action="{{ route('candidate.profile.experience.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label small">Job Title</label><input name="job_title" class="form-control" placeholder="e.g. Software Engineer" required maxlength="150"></div>
                    <div class="col-md-6"><label class="form-label small">Company</label><input name="company_name" class="form-control" placeholder="Company name" required maxlength="150"></div>
                    <div class="col-md-4"><label class="form-label small">Start Date</label><input type="date" name="start_date" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small">End Date</label><input type="date" name="end_date" class="form-control"></div>
                    <div class="col-md-4 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_current" id="isCurrent" value="1"><label for="isCurrent" class="form-check-label">I currently work here</label></div></div>
                    <div class="col-12"><label class="form-label small">Description</label><textarea name="description" class="form-control" rows="2" placeholder="What did you do in this role?" maxlength="3000"></textarea></div>
                    <div class="col-12"><button class="btn btn-outline-primary"><i class="bi bi-plus-lg me-1"></i>Add Experience</button></div>
                </div>
            </form>
        </div></div>

        {{-- Education --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0"><i class="bi bi-mortarboard me-2 text-primary"></i>Education</h6>
                <span class="badge badge-soft-secondary">{{ $profile->educations->count() }}</span>
            </div>
            @forelse($profile->educations as $edu)
            <div class="list-item d-flex justify-content-between align-items-center gap-2">
                <div class="min-w-0">
                    <strong>{{ $edu->degree }}</strong> — {{ $edu->institution }}{{ $edu->field_of_study ? ' · ' . $edu->field_of_study : '' }}
                    <div class="text-muted small">{{ collect([$edu->start_year, $edu->end_year])->filter()->implode(' — ') }}{{ $edu->grade ? ' · ' . $edu->grade : '' }}</div>
                </div>
                <form method="POST" action="{{ route('candidate.profile.education.destroy', $edu->id) }}" onsubmit="return confirm('Remove this education?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button></form>
            </div>
            @empty<p class="text-muted small">No education added yet.</p>@endforelse
            <hr>
            <form method="POST" action="{{ route('candidate.profile.education.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label small">Degree</label><input name="degree" class="form-control" placeholder="e.g. B.Tech Computer Science" required maxlength="150"></div>
                    <div class="col-md-6"><label class="form-label small">Institution</label><input name="institution" class="form-control" placeholder="University / College" required maxlength="150"></div>
                    <div class="col-md-4"><label class="form-label small">Field of Study</label><input name="field_of_study" class="form-control" placeholder="Optional" maxlength="150"></div>
                    <div class="col-md-4"><label class="form-label small">Start Year</label><input type="number" name="start_year" class="form-control" min="1950" max="{{ date('Y') + 5 }}"></div>
                    <div class="col-md-4"><label class="form-label small">End Year</label><input type="number" name="end_year" class="form-control" min="1950" max="{{ date('Y') + 10 }}"></div>
                    <div class="col-md-6"><label class="form-label small">Grade / CGPA</label><input name="grade" class="form-control" placeholder="e.g. 8.5 CGPA" maxlength="50"></div>
                    <div class="col-md-6 d-flex align-items-end"><button class="btn btn-outline-primary"><i class="bi bi-plus-lg me-1"></i>Add Education</button></div>
                </div>
            </form>
        </div></div>

        {{-- Skills --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0"><i class="bi bi-lightning-charge me-2 text-primary"></i>Skills</h6>
                <span class="badge badge-soft-secondary">{{ $profile->skills->count() }}</span>
            </div>
            <form method="POST" action="{{ route('candidate.profile.skills.update') }}" id="skillsForm">
                @csrf
                <div id="skillsContainer">
                    @forelse($profile->skills as $skill)
                    <div class="row g-2 mb-2 align-items-center skill-row">
                        <div class="col-md-6"><select name="skills[{{ $loop->index }}][id]" class="form-select">@foreach($skills as $s)<option value="{{ $s->id }}" {{ $s->id == $skill->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
                        <div class="col-md-4"><select name="skills[{{ $loop->index }}][proficiency]" class="form-select"><option value="beginner" {{ $skill->pivot->proficiency === 'beginner' ? 'selected' : '' }}>Beginner</option><option value="intermediate" {{ $skill->pivot->proficiency === 'intermediate' ? 'selected' : '' }}>Intermediate</option><option value="advanced" {{ $skill->pivot->proficiency === 'advanced' ? 'selected' : '' }}>Advanced</option><option value="expert" {{ $skill->pivot->proficiency === 'expert' ? 'selected' : '' }}>Expert</option></select></div>
                        <div class="col-md-2"><button type="button" class="btn btn-outline-danger w-100" onclick="this.closest('.skill-row').remove()" title="Remove"><i class="bi bi-x-lg"></i></button></div>
                    </div>
                    @empty
                    <p class="text-muted small">No skills selected yet — add some below.</p>
                    @endforelse
                </div>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <button type="button" class="btn btn-outline-secondary" onclick="addSkillRow()"><i class="bi bi-plus-lg me-1"></i>Add Skill</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Skills</button>
                </div>
            </form>
        </div></div>

        {{-- Projects --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0"><i class="bi bi-kanban me-2 text-primary"></i>Projects</h6>
                <span class="badge badge-soft-secondary">{{ $profile->projects->count() }}</span>
            </div>
            @forelse($profile->projects as $proj)
            <div class="list-item">
                <div class="fw-semibold">{{ $proj->title }}</div>
                @if($proj->description)<div class="text-muted small">{{ Str::limit($proj->description, 120) }}</div>@endif
                <div class="d-flex gap-3 mt-1">
                    @if($proj->technologies)<span class="text-muted xsmall"><i class="bi bi-tags me-1"></i>{{ $proj->technologies }}</span>@endif
                    @if($proj->project_url)<a href="{{ $proj->project_url }}" target="_blank" rel="noopener" class="xsmall">View project</a>@endif
                </div>
            </div>
            @empty<p class="text-muted small">No projects added yet.</p>@endforelse
            <hr>
            <form method="POST" action="{{ route('candidate.profile.projects.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label small">Project Title</label><input name="title" class="form-control" placeholder="e.g. E-commerce Website" required maxlength="150"></div>
                    <div class="col-md-6"><label class="form-label small">Project URL</label><input type="url" name="url" class="form-control" placeholder="https://" maxlength="255"></div>
                    <div class="col-12"><label class="form-label small">Description</label><textarea name="description" class="form-control" rows="2" placeholder="What does this project do?" maxlength="3000"></textarea></div>
                    <div class="col-md-8"><label class="form-label small">Technologies</label><input name="technologies" class="form-control" placeholder="e.g. Laravel, Vue.js, MySQL" maxlength="255"></div>
                    <div class="col-md-4 d-flex align-items-end"><button class="btn btn-outline-primary w-100"><i class="bi bi-plus-lg me-1"></i>Add Project</button></div>
                </div>
            </form>
        </div></div>

        {{-- Certifications --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0"><i class="bi bi-patch-check me-2 text-primary"></i>Certifications</h6>
                <span class="badge badge-soft-secondary">{{ $profile->certifications->count() }}</span>
            </div>
            @forelse($profile->certifications as $cert)
            <div class="list-item">
                <div class="fw-semibold">{{ $cert->name }}</div>
                <div class="text-muted small">{{ $cert->issuing_organization }}@if($cert->issue_date) · {{ $cert->issue_date->format('M Y') }}@endif</div>
                @if($cert->credential_url)<a href="{{ $cert->credential_url }}" target="_blank" rel="noopener" class="xsmall">Verify credential</a>@endif
            </div>
            @empty<p class="text-muted small">No certifications added yet.</p>@endforelse
            <hr>
            <form method="POST" action="{{ route('candidate.profile.certifications.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label small">Certification Name</label><input name="name" class="form-control" placeholder="e.g. AWS Certified Developer" required maxlength="150"></div>
                    <div class="col-md-6"><label class="form-label small">Issuing Organization</label><input name="issuing_organization" class="form-control" placeholder="e.g. Amazon Web Services" maxlength="150"></div>
                    <div class="col-md-6"><label class="form-label small">Issue Date</label><input type="date" name="issue_date" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label small">Credential URL</label><input type="url" name="credential_url" class="form-control" placeholder="https://" maxlength="255"></div>
                    <div class="col-12"><button class="btn btn-outline-primary"><i class="bi bi-plus-lg me-1"></i>Add Certification</button></div>
                </div>
            </form>
        </div></div>
    </div>

    {{-- Sidebar column --}}
    <div class="col-lg-4">
        {{-- Privacy --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title mb-1"><i class="bi bi-shield-lock me-2 text-primary"></i>Privacy Settings</h6>
            <p class="text-muted small mb-3">Control who can find and view your profile.</p>
            <form method="POST" action="{{ route('candidate.profile.privacy') }}">
                @csrf @method('PUT')
                <div class="mb-3">
                    <label class="form-label">Profile Visibility</label>
                    <select name="profile_visibility" class="form-select">
                        <option value="public" {{ old('profile_visibility', $profile->profile_visibility) === 'public' ? 'selected' : '' }}>Public — visible to everyone</option>
                        <option value="registered" {{ old('profile_visibility', $profile->profile_visibility) === 'registered' ? 'selected' : '' }}>Registered users only</option>
                        <option value="private" {{ old('profile_visibility', $profile->profile_visibility) === 'private' ? 'selected' : '' }}>Private — only you can see</option>
                    </select>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="searchable" id="searchable" value="1" {{ old('searchable', $profile->searchable) ? 'checked' : '' }}>
                    <label class="form-check-label" for="searchable">Appear in employer searches</label>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="hide_contact_info" id="hideContact" value="1" {{ old('hide_contact_info', $profile->hide_contact_info ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label" for="hideContact">Hide contact info</label>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="hide_current_company" id="hideCompany" value="1" {{ old('hide_current_company', $profile->hide_current_company ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label" for="hideCompany">Hide current company</label>
                </div>
                <button class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i>Save Privacy</button>
            </form>
        </div></div>

        {{-- Profile strength --}}
        <div class="card"><div class="card-body">
            <h6 class="card-title mb-3"><i class="bi bi-graph-up me-2 text-primary"></i>Profile Strength</h6>
            @php $pct = (int) ($profile->profile_completion ?? 0); @endphp
            <div class="progress mb-2" style="height:8px"><div class="progress-bar" style="width:{{ $pct }}%"></div></div>
            <div class="d-flex justify-content-between small mb-3"><span class="text-muted">{{ $pct }}% complete</span><span class="text-muted">{{ $profile->experiences->count() }} exp · {{ $profile->skills->count() }} skills</span></div>
            <ul class="list-unstyled small mb-0">
                <li class="mb-2 d-flex gap-2"><i class="bi {{ $profile->headline ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }}"></i>Headline</li>
                <li class="mb-2 d-flex gap-2"><i class="bi {{ $profile->about ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }}"></i>About summary</li>
                <li class="mb-2 d-flex gap-2"><i class="bi {{ $profile->experiences->isNotEmpty() ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }}"></i>Work experience</li>
                <li class="mb-2 d-flex gap-2"><i class="bi {{ $profile->skills->isNotEmpty() ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }}"></i>Skills</li>
                <li class="mb-2 d-flex gap-2"><i class="bi {{ $user->avatar ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }}"></i>Profile photo</li>
                <li class="d-flex gap-2"><i class="bi {{ $profile->current_location ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }}"></i>Location</li>
            </ul>
        </div></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let skillIndex = {{ $profile->skills->count() }};
const skillOptions = `@foreach($skills as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach`;
function addSkillRow() {
    const html = `<div class="row g-2 mb-2 align-items-center skill-row">
        <div class="col-md-6"><select name="skills[${skillIndex}][id]" class="form-select">${skillOptions}</select></div>
        <div class="col-md-4"><select name="skills[${skillIndex}][proficiency]" class="form-select"><option value="beginner">Beginner</option><option value="intermediate" selected>Intermediate</option><option value="advanced">Advanced</option><option value="expert">Expert</option></select></div>
        <div class="col-md-2"><button type="button" class="btn btn-outline-danger w-100" onclick="this.closest('.skill-row').remove()" title="Remove"><i class="bi bi-x-lg"></i></button></div>
    </div>`;
    document.getElementById('skillsContainer').insertAdjacentHTML('beforeend', html);
    skillIndex++;
}
</script>
@endpush
