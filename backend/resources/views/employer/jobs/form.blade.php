@extends('layouts.dashboard')
@section('title', $mode === 'edit' ? 'Edit Job' : 'Post a Job')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', $mode === 'edit' ? 'Edit Job' : 'Post a Job')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Home</a></li>
    <li class="breadcrumb-item"><a href="{{ route('employer.jobs.index') }}">My Jobs</a></li>
    <li class="breadcrumb-item active">{{ $mode === 'edit' ? 'Edit' : 'Post a Job' }}</li>
@endsection

@php
    $isEdit = $mode === 'edit' && $job->exists;
    $formAction = $isEdit ? route('employer.jobs.update', $job) : route('employer.jobs.store');
    $selectedSkills = collect(old('skills', $isEdit ? $job->skills->pluck('id')->all() : []));
    $benefits = old('benefits');
    if ($benefits === null && $isEdit) {
        $benefits = is_array($job->benefits) ? $job->benefits : (json_decode($job->benefits ?? '[]', true) ?: []);
    }
    $benefits = $benefits ?? [''];
    $questions = old('questions');
    if ($questions === null && $isEdit) {
        $questions = $job->screeningQuestions->map(fn ($q) => [
            'question' => $q->question,
            'type' => $q->type ?? 'text',
            'options' => is_array($q->options) ? implode(', ', $q->options) : $q->options,
            'required' => $q->is_required ? '1' : '',
        ])->all();
    }
    $questions = $questions ?? [];
    if (empty($questions)) $questions = [['question' => '', 'type' => 'text', 'options' => '', 'required' => '']];
@endphp

@push('styles')
<style>
    .job-form-section { scroll-margin-top: 90px; }
    .job-form-nav .nav-link { color: var(--text-secondary); font-size: .85rem; font-weight: 500; padding: .45rem .9rem; border-radius: 10px; white-space: nowrap; }
    .job-form-nav .nav-link.active, .job-form-nav .nav-link:hover { background: var(--gradient-soft); color: var(--primary); }
    .sticky-actions {
        position: sticky; bottom: 0; z-index: 20;
        background: rgba(255,255,255,.92); backdrop-filter: blur(8px);
        border-top: 1px solid var(--border);
        padding: .9rem 0; margin-top: 1rem;
    }
</style>
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-1 fw-800">{{ $isEdit ? 'Edit Job' : 'Post a New Job' }}</h4>
        <p class="text-muted mb-0">{{ $isEdit ? 'Update the details of your job posting' : 'Fill in the details below to publish a new job' }}</p>
    </div>
    <a href="{{ route('employer.jobs.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to Jobs</a>
</div>

{{-- Section quick-nav --}}
<nav class="job-form-nav mb-4">
    <div class="d-flex gap-2 overflow-auto pb-1">
        <a class="nav-link" href="#sec-basic"><i class="bi bi-info-circle me-1"></i>Basic Info</a>
        <a class="nav-link" href="#sec-classification"><i class="bi bi-tags me-1"></i>Classification</a>
        <a class="nav-link" href="#sec-location"><i class="bi bi-geo-alt me-1"></i>Location</a>
        <a class="nav-link" href="#sec-salary"><i class="bi bi-cash-stack me-1"></i>Salary</a>
        <a class="nav-link" href="#sec-skills"><i class="bi bi-stars me-1"></i>Skills</a>
        <a class="nav-link" href="#sec-questions"><i class="bi bi-question-circle me-1"></i>Screening</a>
    </div>
</nav>

<form method="POST" action="{{ $formAction }}" id="jobForm">
    @csrf
    @if($isEdit) @method('PUT') @endif

    {{-- Basic information --}}
    <div class="card mb-4 job-form-section" id="sec-basic"><div class="card-body">
        <h6 class="card-title mb-1"><i class="bi bi-info-circle me-2 text-primary"></i>Basic Information</h6>
        <p class="text-muted small mb-3">Tell candidates what the role is about.</p>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label">Job Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror" maxlength="200"
                       value="{{ old('title', $job->title) }}" placeholder="e.g. Senior PHP Developer" required>
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label">Description <span class="text-danger">*</span></label>
                <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="6" required>{{ old('description', $job->description) }}</textarea>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Describe the role, responsibilities and what candidates can expect.</div>
            </div>
            <div class="col-12">
                <label class="form-label">Responsibilities</label>
                <textarea name="responsibilities" class="form-control" rows="4" placeholder="One responsibility per line">{{ old('responsibilities', $job->responsibilities) }}</textarea>
            </div>
            <div class="col-12">
                <label class="form-label">Eligibility Criteria</label>
                <textarea name="eligibility_criteria" class="form-control" rows="4" placeholder="Qualifications, skills and experience required">{{ old('eligibility_criteria', $job->eligibility_criteria) }}</textarea>
            </div>
            <div class="col-12">
                <label class="form-label">Benefits</label>
                <div id="benefitsWrap">
                    @foreach($benefits as $i => $benefit)
                    <div class="input-group mb-2 benefit-row">
                        <input type="text" name="benefits[]" class="form-control" value="{{ $benefit }}" placeholder="e.g. Health insurance, Flexible hours">
                        <button type="button" class="btn btn-outline-danger remove-benefit" title="Remove"><i class="bi bi-x"></i></button>
                    </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary" id="addBenefit"><i class="bi bi-plus"></i> Add Benefit</button>
            </div>
        </div>
    </div></div>

    {{-- Classification --}}
    <div class="card mb-4 job-form-section" id="sec-classification"><div class="card-body">
        <h6 class="card-title mb-1"><i class="bi bi-tags me-2 text-primary"></i>Classification</h6>
        <p class="text-muted small mb-3">Category, type and work mode help candidates find this job.</p>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Category <span class="text-danger">*</span></label>
                <select name="job_category_id" id="jobCategory" class="form-select @error('job_category_id') is-invalid @enderror" required>
                    <option value="">Select category</option>
                    @foreach($formData['categories'] as $cat)
                    <option value="{{ $cat->id }}" {{ (string) old('job_category_id', $job->job_category_id) === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
                @error('job_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">Subcategory</label>
                <select name="job_subcategory_id" id="jobSubcategory" class="form-select">
                    <option value="">Select subcategory</option>
                    @foreach($formData['subcategories'] as $sub)
                    <option value="{{ $sub->id }}" data-category="{{ $sub->job_category_id }}" {{ (string) old('job_subcategory_id', $job->job_subcategory_id) === (string) $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Industry</label>
                <select name="industry_id" class="form-select">
                    <option value="">Select industry</option>
                    @foreach($formData['industries'] as $ind)
                    <option value="{{ $ind->id }}" {{ (string) old('industry_id', $job->industry_id) === (string) $ind->id ? 'selected' : '' }}>{{ $ind->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Job Type <span class="text-danger">*</span></label>
                <select name="job_type_id" class="form-select @error('job_type_id') is-invalid @enderror" required>
                    <option value="">Select type</option>
                    @foreach($formData['jobTypes'] as $t)
                    <option value="{{ $t->id }}" {{ (string) old('job_type_id', $job->job_type_id) === (string) $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                    @endforeach
                </select>
                @error('job_type_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">Work Mode <span class="text-danger">*</span></label>
                <select name="work_mode_id" class="form-select @error('work_mode_id') is-invalid @enderror" required>
                    <option value="">Select mode</option>
                    @foreach($formData['workModes'] as $m)
                    <option value="{{ $m->id }}" {{ (string) old('work_mode_id', $job->work_mode_id) === (string) $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                    @endforeach
                </select>
                @error('work_mode_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">Experience Level</label>
                <select name="experience_level_id" class="form-select">
                    <option value="">Select level</option>
                    @foreach($formData['experienceLevels'] as $el)
                    <option value="{{ $el->id }}" {{ (string) old('experience_level_id', $job->experience_level_id) === (string) $el->id ? 'selected' : '' }}>{{ $el->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Qualification</label>
                <select name="qualification_id" class="form-select">
                    <option value="">Select qualification</option>
                    @foreach($formData['qualifications'] as $q)
                    <option value="{{ $q->id }}" {{ (string) old('qualification_id', $job->qualification_id) === (string) $q->id ? 'selected' : '' }}>{{ $q->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Department</label>
                <select name="department_id" class="form-select">
                    <option value="">Select department</option>
                    @foreach($formData['departments'] as $d)
                    <option value="{{ $d->id }}" {{ (string) old('department_id', $job->department_id) === (string) $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Designation</label>
                <select name="designation_id" class="form-select">
                    <option value="">Select designation</option>
                    @foreach($formData['designations'] as $d)
                    <option value="{{ $d->id }}" {{ (string) old('designation_id', $job->designation_id) === (string) $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div></div>

    {{-- Location --}}
    <div class="card mb-4 job-form-section" id="sec-location"><div class="card-body">
        <h6 class="card-title mb-1"><i class="bi bi-geo-alt me-2 text-primary"></i>Location</h6>
        <p class="text-muted small mb-3">Where is this role based?</p>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Country</label>
                <select name="country_id" id="country" class="form-select">
                    <option value="">Select country</option>
                    @foreach($formData['countries'] as $c)
                    <option value="{{ $c->id }}" {{ (string) old('country_id', $job->country_id) === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">State</label>
                <select name="state_id" id="state" class="form-select">
                    <option value="">Select state</option>
                    @foreach($formData['states'] as $s)
                    <option value="{{ $s->id }}" data-country="{{ $s->country_id }}" {{ (string) old('state_id', $job->state_id) === (string) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">City</label>
                <select name="city_id" id="city" class="form-select">
                    <option value="">Select city</option>
                    @foreach($formData['cities'] as $c)
                    <option value="{{ $c->id }}" data-state="{{ $c->state_id }}" {{ (string) old('city_id', $job->city_id) === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <label class="form-label">Location Text</label>
                <input type="text" name="location_text" class="form-control" maxlength="150"
                       value="{{ old('location_text', $job->location_text) }}" placeholder="e.g. Mumbai, India or 'Remote - India'">
            </div>
            <div class="col-12">
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="is_remote" value="1" id="isRemote" {{ old('is_remote', $job->is_remote) ? 'checked' : '' }}>
                    <label class="form-check-label" for="isRemote"><i class="bi bi-wifi me-1"></i>Remote-friendly</label>
                </div>
            </div>
        </div>
    </div></div>

    {{-- Salary & vacancies --}}
    <div class="card mb-4 job-form-section" id="sec-salary"><div class="card-body">
        <h6 class="card-title mb-1"><i class="bi bi-cash-stack me-2 text-primary"></i>Salary &amp; Vacancies</h6>
        <p class="text-muted small mb-3">Compensation details and number of openings.</p>
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Min Salary</label>
                <input type="number" name="salary_min" class="form-control @error('salary_min') is-invalid @enderror" min="0" step="0.01"
                       value="{{ old('salary_min', $job->salary_min) }}">
                @error('salary_min')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3">
                <label class="form-label">Max Salary</label>
                <input type="number" name="salary_max" class="form-control @error('salary_max') is-invalid @enderror" min="0" step="0.01"
                       value="{{ old('salary_max', $job->salary_max) }}">
                @error('salary_max')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-2">
                <label class="form-label">Currency</label>
                <input type="text" name="salary_currency" class="form-control" maxlength="10"
                       value="{{ old('salary_currency', $job->salary_currency ?? 'INR') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Period</label>
                <select name="salary_period" class="form-select">
                    @foreach(['hourly' => 'Hourly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'] as $val => $label)
                    <option value="{{ $val }}" {{ old('salary_period', $job->salary_period ?? 'yearly') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Vacancies <span class="text-danger">*</span></label>
                <input type="number" name="vacancies" class="form-control @error('vacancies') is-invalid @enderror" min="1" max="500" required
                       value="{{ old('vacancies', $job->vacancies ?? 1) }}">
                @error('vacancies')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="salary_visible" value="1" id="salaryVisible" {{ old('salary_visible', $job->salary_visible ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="salaryVisible">Show salary to candidates</label>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label">Application Deadline</label>
                <input type="date" name="application_deadline" class="form-control" min="{{ now()->addDay()->toDateString() }}"
                       value="{{ old('application_deadline', optional($job->application_deadline)->toDateString()) }}">
                <div class="form-text">Leave empty for no deadline.</div>
            </div>
            <div class="col-12">
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="is_fresher_friendly" value="1" id="fresherFriendly" {{ old('is_fresher_friendly', $job->is_fresher_friendly) ? 'checked' : '' }}>
                    <label class="form-check-label" for="fresherFriendly">Fresher-friendly</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="is_internship" value="1" id="isInternship" {{ old('is_internship', $job->is_internship) ? 'checked' : '' }}>
                    <label class="form-check-label" for="isInternship">Internship</label>
                </div>
            </div>
        </div>
    </div></div>

    {{-- Skills --}}
    <div class="card mb-4 job-form-section" id="sec-skills"><div class="card-body">
        <h6 class="card-title mb-1"><i class="bi bi-stars me-2 text-primary"></i>Required Skills</h6>
        <p class="text-muted small mb-3">Select skills candidates must have.</p>
        <div class="row g-2">
            @foreach($formData['skills'] as $skill)
            <div class="col-6 col-md-3">
                <div class="form-check">
                    <input class="form-check-input skill-check" type="checkbox" name="skills[]" value="{{ $skill->id }}" id="skill_{{ $skill->id }}"
                           {{ $selectedSkills->contains($skill->id) ? 'checked' : '' }}>
                    <label class="form-check-label" for="skill_{{ $skill->id }}">{{ $skill->name }}</label>
                </div>
            </div>
            @endforeach
        </div>
        @if($formData['skills']->isEmpty())<p class="text-muted small mb-0">No skills available.</p>@endif
    </div></div>

    {{-- Screening questions --}}
    <div class="card mb-4 job-form-section" id="sec-questions"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <h6 class="card-title mb-0"><i class="bi bi-question-circle me-2 text-primary"></i>Screening Questions</h6>
            <button type="button" class="btn btn-sm btn-outline-primary" id="addQuestion"><i class="bi bi-plus"></i> Add Question</button>
        </div>
        <p class="text-muted small mb-3">Optional questions shown to candidates when they apply.</p>
        <div id="questionsWrap">
            @foreach($questions as $i => $q)
            <div class="question-row border rounded p-3 mb-3">
                <div class="row g-2">
                    <div class="col-md-6">
                        <input type="text" name="questions[{{ $i }}][question]" class="form-control" placeholder="Question text" value="{{ $q['question'] ?? '' }}">
                    </div>
                    <div class="col-md-2">
                        <select name="questions[{{ $i }}][type]" class="form-select">
                            @foreach(['text' => 'Text', 'textarea' => 'Textarea', 'number' => 'Number', 'select' => 'Dropdown', 'yes_no' => 'Yes/No'] as $val => $label)
                            <option value="{{ $val }}" {{ ($q['type'] ?? 'text') === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="questions[{{ $i }}][options]" class="form-control" placeholder="Options (comma separated)" value="{{ $q['options'] ?? '' }}">
                    </div>
                    <div class="col-md-1 d-flex align-items-center gap-1">
                        <div class="form-check" title="Required">
                            <input class="form-check-input" type="checkbox" name="questions[{{ $i }}][required]" value="1" id="qreq_{{ $i }}" {{ !empty($q['required']) ? 'checked' : '' }}>
                            <label class="form-check-label small" for="qreq_{{ $i }}">Req</label>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-danger remove-question"><i class="bi bi-x"></i></button>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div></div>

    {{-- Sticky submit bar --}}
    <div class="sticky-actions">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="text-muted small">
                <i class="bi bi-info-circle me-1"></i>
                {{ $isEdit ? 'Changes are saved immediately.' : 'New jobs go live after admin approval unless auto-approval is enabled.' }}
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('employer.jobs.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check-lg me-1"></i>{{ $isEdit ? 'Save Changes' : 'Post Job' }}</button>
            </div>
        </div>
    </div>
</form>

<template id="questionTemplate">
    <div class="question-row border rounded p-3 mb-3">
        <div class="row g-2">
            <div class="col-md-6">
                <input type="text" name="questions[__INDEX__][question]" class="form-control" placeholder="Question text">
            </div>
            <div class="col-md-2">
                <select name="questions[__INDEX__][type]" class="form-select">
                    <option value="text">Text</option>
                    <option value="textarea">Textarea</option>
                    <option value="number">Number</option>
                    <option value="select">Dropdown</option>
                    <option value="yes_no">Yes/No</option>
                </select>
            </div>
            <div class="col-md-3">
                <input type="text" name="questions[__INDEX__][options]" class="form-control" placeholder="Options (comma separated)">
            </div>
            <div class="col-md-1 d-flex align-items-center gap-1">
                <div class="form-check" title="Required">
                    <input class="form-check-input" type="checkbox" name="questions[__INDEX__][required]" value="1" id="qreq___INDEX__">
                    <label class="form-check-label small" for="qreq___INDEX__">Req</label>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger remove-question"><i class="bi bi-x"></i></button>
            </div>
        </div>
    </div>
</template>
@endsection

@push('scripts')
<script>
(function () {
    // Dependent selects: category -> subcategory, country -> state -> city
    function filterOptions(selectId, dataAttr, parentValue) {
        var sel = document.getElementById(selectId);
        if (!sel) return;
        var selected = sel.value;
        sel.querySelectorAll('option[data-' + dataAttr + ']').forEach(function (opt) {
            opt.hidden = parentValue !== '' && opt.getAttribute('data-' + dataAttr) !== parentValue;
            opt.disabled = opt.hidden;
        });
        var stillVisible = sel.querySelector('option[value="' + selected + '"]:not([disabled])');
        if (!stillVisible) sel.value = '';
    }

    var cat = document.getElementById('jobCategory');
    var sub = document.getElementById('jobSubcategory');
    if (cat && sub) {
        cat.addEventListener('change', function () { filterOptions('jobSubcategory', 'category', this.value); });
        filterOptions('jobSubcategory', 'category', cat.value);
    }

    var country = document.getElementById('country');
    var state = document.getElementById('state');
    var city = document.getElementById('city');
    if (country && state) {
        country.addEventListener('change', function () {
            filterOptions('state', 'country', this.value);
            var st = document.getElementById('state');
            filterOptions('city', 'state', st ? st.value : '');
        });
        filterOptions('state', 'country', country.value);
    }
    if (state && city) {
        state.addEventListener('change', function () { filterOptions('city', 'state', this.value); });
        filterOptions('city', 'state', state.value);
    }

    // Benefits
    var wrap = document.getElementById('benefitsWrap');
    document.getElementById('addBenefit').addEventListener('click', function () {
        var row = document.createElement('div');
        row.className = 'input-group mb-2 benefit-row';
        row.innerHTML = '<input type="text" name="benefits[]" class="form-control" placeholder="e.g. Health insurance, Flexible hours">' +
            '<button type="button" class="btn btn-outline-danger remove-benefit" title="Remove"><i class="bi bi-x"></i></button>';
        wrap.appendChild(row);
    });
    wrap.addEventListener('click', function (e) {
        var btn = e.target.closest('.remove-benefit');
        if (btn && wrap.querySelectorAll('.benefit-row').length > 1) btn.closest('.benefit-row').remove();
    });

    // Screening questions
    var qWrap = document.getElementById('questionsWrap');
    var tpl = document.getElementById('questionTemplate');
    var qIndex = {{ count($questions) }};
    document.getElementById('addQuestion').addEventListener('click', function () {
        var html = tpl.innerHTML.replace(/__INDEX__/g, qIndex++);
        var div = document.createElement('div');
        div.innerHTML = html;
        qWrap.appendChild(div.firstElementChild);
    });
    qWrap.addEventListener('click', function (e) {
        var btn = e.target.closest('.remove-question');
        if (btn && qWrap.querySelectorAll('.question-row').length > 1) btn.closest('.question-row').remove();
    });

    // Highlight active section in quick-nav
    var navLinks = document.querySelectorAll('.job-form-nav .nav-link');
    var sections = document.querySelectorAll('.job-form-section');
    if ('IntersectionObserver' in window && sections.length) {
        var obs = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    navLinks.forEach(function (l) { l.classList.remove('active'); });
                    var link = document.querySelector('.job-form-nav a[href="#' + entry.target.id + '"]');
                    if (link) link.classList.add('active');
                }
            });
        }, { rootMargin: '-20% 0px -70% 0px' });
        sections.forEach(function (s) { obs.observe(s); });
    }
})();
</script>
@endpush
