@extends('layouts.dashboard')
@section('title', 'Edit Resume')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'Edit Resume')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('candidate.resume-builder.index') }}">Resume Builder</a></li>
    <li class="breadcrumb-item active">{{ $resume->title }}</li>
@endsection

@push('styles')
<style>.min-w-0{min-width:0}</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div class="min-w-0">
        <input id="resumeTitle" class="form-control fw-bold fs-5 border-0 px-0" style="max-width:420px" value="{{ $resume->title }}" maxlength="150">
        <p class="text-muted small mb-0">Editing "{{ $resume->template?->name ?? 'Custom' }}" template · changes preview automatically</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('candidate.resume-builder.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
        <a href="{{ route('candidate.resume-builder.preview', $resume) }}" class="btn btn-outline-secondary" target="_blank"><i class="bi bi-eye me-1"></i>Preview</a>
        <a href="{{ route('candidate.resume-builder.download', $resume) }}" class="btn btn-outline-success"><i class="bi bi-download me-1"></i>Download</a>
        <button class="btn btn-primary" onclick="saveResume(false)"><i class="bi bi-check-lg me-1"></i>Save</button>
    </div>
</div>

<div class="row g-4">
    {{-- Form column --}}
    <div class="col-lg-7">
        {{-- Personal --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title mb-3"><i class="bi bi-person me-2 text-primary"></i>Personal Information</h6>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Full Name</label><input class="form-control field" data-section="personal" data-field="name" value="{{ $resume->content['personal']['name'] ?? auth()->user()->name }}"></div>
                <div class="col-md-6"><label class="form-label">Headline</label><input class="form-control field" data-section="personal" data-field="headline" value="{{ $resume->content['personal']['headline'] ?? '' }}" placeholder="e.g. Senior Developer"></div>
                <div class="col-md-6"><label class="form-label">Email</label><input class="form-control field" data-section="personal" data-field="email" value="{{ $resume->content['personal']['email'] ?? auth()->user()->email }}"></div>
                <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control field" data-section="personal" data-field="phone" value="{{ $resume->content['personal']['phone'] ?? auth()->user()->phone }}"></div>
                <div class="col-md-6"><label class="form-label">Location</label><input class="form-control field" data-section="personal" data-field="location" value="{{ $resume->content['personal']['location'] ?? '' }}"></div>
                <div class="col-md-6"><label class="form-label">LinkedIn</label><input class="form-control field" data-section="personal" data-field="linkedin" value="{{ $resume->content['personal']['linkedin'] ?? '' }}"></div>
                <div class="col-md-6"><label class="form-label">Portfolio</label><input class="form-control field" data-section="personal" data-field="portfolio" value="{{ $resume->content['personal']['portfolio'] ?? '' }}"></div>
            </div>
        </div></div>

        {{-- Summary --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title mb-3"><i class="bi bi-card-text me-2 text-primary"></i>Professional Summary</h6>
            <textarea class="form-control field" data-section="summary" rows="4" placeholder="Brief career summary">{{ $resume->content['summary'] ?? '' }}</textarea>
        </div></div>

        {{-- Experience --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0"><i class="bi bi-briefcase me-2 text-primary"></i>Experience</h6>
                <button class="btn btn-sm btn-outline-primary" onclick="addExp()"><i class="bi bi-plus-lg me-1"></i>Add</button>
            </div>
            <div id="expContainer">
                @forelse($resume->content['experience'] ?? [] as $i => $exp)
                <div class="exp-item border rounded p-3 mb-3">
                    <div class="d-flex justify-content-end mb-2">
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.exp-item').remove();collectAndPreview()"><i class="bi bi-trash"></i></button>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6"><input class="form-control form-control-sm field" data-section="experience" data-index="{{ $i }}" data-field="title" value="{{ $exp['title'] ?? '' }}" placeholder="Job title"></div>
                        <div class="col-md-6"><input class="form-control form-control-sm field" data-section="experience" data-index="{{ $i }}" data-field="company" value="{{ $exp['company'] ?? '' }}" placeholder="Company"></div>
                        <div class="col-md-3"><input class="form-control form-control-sm field" data-section="experience" data-index="{{ $i }}" data-field="start" value="{{ $exp['start'] ?? '' }}" placeholder="Start (e.g. Jan 2020)"></div>
                        <div class="col-md-3"><input class="form-control form-control-sm field" data-section="experience" data-index="{{ $i }}" data-field="end" value="{{ $exp['end'] ?? '' }}" placeholder="End (or Present)"></div>
                        <div class="col-12"><textarea class="form-control form-control-sm field" data-section="experience" data-index="{{ $i }}" data-field="description" rows="2" placeholder="Description">{{ $exp['description'] ?? '' }}</textarea></div>
                    </div>
                </div>
                @empty<p class="text-muted small">No experience added — click Add.</p>@endforelse
            </div>
        </div></div>

        {{-- Education --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0"><i class="bi bi-mortarboard me-2 text-primary"></i>Education</h6>
                <button class="btn btn-sm btn-outline-primary" onclick="addEdu()"><i class="bi bi-plus-lg me-1"></i>Add</button>
            </div>
            <div id="eduContainer">
                @forelse($resume->content['education'] ?? [] as $i => $edu)
                <div class="edu-item border rounded p-3 mb-3">
                    <div class="d-flex justify-content-end mb-2">
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.edu-item').remove();collectAndPreview()"><i class="bi bi-trash"></i></button>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6"><input class="form-control form-control-sm field" data-section="education" data-index="{{ $i }}" data-field="degree" value="{{ $edu['degree'] ?? '' }}" placeholder="Degree"></div>
                        <div class="col-md-6"><input class="form-control form-control-sm field" data-section="education" data-index="{{ $i }}" data-field="institution" value="{{ $edu['institution'] ?? '' }}" placeholder="Institution"></div>
                        <div class="col-md-4"><input class="form-control form-control-sm field" data-section="education" data-index="{{ $i }}" data-field="field" value="{{ $edu['field'] ?? '' }}" placeholder="Field of study"></div>
                        <div class="col-md-4"><input class="form-control form-control-sm field" data-section="education" data-index="{{ $i }}" data-field="year" value="{{ $edu['year'] ?? '' }}" placeholder="Year"></div>
                        <div class="col-md-4"><input class="form-control form-control-sm field" data-section="education" data-index="{{ $i }}" data-field="grade" value="{{ $edu['grade'] ?? '' }}" placeholder="Grade / CGPA"></div>
                    </div>
                </div>
                @empty<p class="text-muted small">No education added — click Add.</p>@endforelse
            </div>
        </div></div>

        {{-- Projects --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0"><i class="bi bi-kanban me-2 text-primary"></i>Projects</h6>
                <button class="btn btn-sm btn-outline-primary" onclick="addProject()"><i class="bi bi-plus-lg me-1"></i>Add</button>
            </div>
            <div id="projectContainer">
                @forelse($resume->content['projects'] ?? [] as $i => $proj)
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex justify-content-end mb-2">
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.project-item').remove();collectAndPreview()"><i class="bi bi-trash"></i></button>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6"><input class="form-control form-control-sm field" data-section="projects" data-index="{{ $i }}" data-field="title" value="{{ $proj['title'] ?? '' }}" placeholder="Project title"></div>
                        <div class="col-md-6"><input class="form-control form-control-sm field" data-section="projects" data-index="{{ $i }}" data-field="url" value="{{ $proj['url'] ?? '' }}" placeholder="Project URL"></div>
                        <div class="col-12"><textarea class="form-control form-control-sm field" data-section="projects" data-index="{{ $i }}" data-field="description" rows="2" placeholder="Description">{{ $proj['description'] ?? '' }}</textarea></div>
                    </div>
                </div>
                @empty<p class="text-muted small">No projects added — click Add.</p>@endforelse
            </div>
        </div></div>

        {{-- Certifications --}}
        <div class="card mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="card-title mb-0"><i class="bi bi-patch-check me-2 text-primary"></i>Certifications</h6>
                <button class="btn btn-sm btn-outline-primary" onclick="addCert()"><i class="bi bi-plus-lg me-1"></i>Add</button>
            </div>
            <div id="certContainer">
                @forelse($resume->content['certifications'] ?? [] as $i => $cert)
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex justify-content-end mb-2">
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.cert-item').remove();collectAndPreview()"><i class="bi bi-trash"></i></button>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6"><input class="form-control form-control-sm field" data-section="certifications" data-index="{{ $i }}" data-field="name" value="{{ $cert['name'] ?? '' }}" placeholder="Certification name"></div>
                        <div class="col-md-6"><input class="form-control form-control-sm field" data-section="certifications" data-index="{{ $i }}" data-field="organization" value="{{ $cert['organization'] ?? '' }}" placeholder="Issuing organization"></div>
                        <div class="col-md-6"><input class="form-control form-control-sm field" data-section="certifications" data-index="{{ $i }}" data-field="year" value="{{ $cert['year'] ?? '' }}" placeholder="Year"></div>
                    </div>
                </div>
                @empty<p class="text-muted small">No certifications added — click Add.</p>@endforelse
            </div>
        </div></div>

        {{-- Skills --}}
        <div class="card mb-4"><div class="card-body">
            <h6 class="card-title mb-3"><i class="bi bi-lightning me-2 text-primary"></i>Skills</h6>
            <div class="d-flex flex-wrap gap-2" id="skillsTags">
                @foreach($resume->content['skills'] ?? [] as $skill)
                <span class="skill-chip editable">{{ $skill }} <i class="bi bi-x" onclick="this.parentElement.remove();collectAndPreview()"></i></span>
                @endforeach
            </div>
            <div class="input-group mt-3" style="max-width:320px">
                <input class="form-control form-control-sm" id="newSkill" placeholder="Add a skill" onkeydown="if(event.key==='Enter'){event.preventDefault();addSkillTag()}">
                <button class="btn btn-outline-primary btn-sm" onclick="addSkillTag()">Add</button>
            </div>
        </div></div>
    </div>

    {{-- Preview column --}}
    <div class="col-lg-5">
        <div class="card sticky-top" style="top:80px">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Live Preview</h6>
                <span class="badge badge-soft-secondary">Auto-updates</span>
            </div>
            <div class="card-body p-0" style="max-height:720px;overflow:auto">
                <iframe id="previewFrame" src="{{ route('candidate.resume-builder.preview', $resume) }}" title="Resume preview" style="width:100%;height:720px;border:none"></iframe>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const resumeId = {{ $resume->id }};
let saveTimer;
let expIndex = {{ count($resume->content['experience'] ?? []) }};
let eduIndex = {{ count($resume->content['education'] ?? []) }};
let projIndex = {{ count($resume->content['projects'] ?? []) }};
let certIndex = {{ count($resume->content['certifications'] ?? []) }};

document.querySelectorAll('.field').forEach(el => {
    el.addEventListener('input', () => { clearTimeout(saveTimer); saveTimer = setTimeout(collectAndPreview, 800); });
});

function collectAndPreview() {
    const data = collectData();
    const frame = document.getElementById('previewFrame');
    if (frame && frame.contentWindow) frame.contentWindow.postMessage({type: 'update', data: data}, '*');
}

function collectData() {
    const data = {personal: {}, summary: '', experience: [], education: [], projects: [], certifications: [], skills: []};
    document.querySelectorAll('.field').forEach(el => {
        const sec = el.dataset.section;
        if (sec === 'personal') data.personal[el.dataset.field] = el.value;
        else if (sec === 'summary') data.summary = el.value;
        else if (['experience','education','projects','certifications'].includes(sec)) {
            const idx = parseInt(el.dataset.index || 0);
            if (!data[sec][idx]) data[sec][idx] = {};
            data[sec][idx][el.dataset.field] = el.value;
        }
    });
    ['experience','education','projects','certifications'].forEach(sec => {
        const key = sec === 'experience' ? 'title' : (sec === 'education' ? 'degree' : (sec === 'projects' ? 'title' : 'name'));
        data[sec] = data[sec].filter(x => x[key]);
    });
    document.querySelectorAll('#skillsTags .skill-chip').forEach(el => {
        const txt = el.cloneNode(true); txt.querySelector('i')?.remove();
        const val = txt.textContent.trim(); if (val) data.skills.push(val);
    });
    return data;
}

function saveResume(markComplete) {
    const title = document.getElementById('resumeTitle').value.trim() || 'Untitled Resume';
    fetch(`{{ route('candidate.resume-builder.update', $resume) }}`, {
        method: 'PUT',
        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': JP.csrf(), 'Accept': 'application/json'},
        body: JSON.stringify({title: title, content: collectData(), is_draft: !markComplete})
    }).then(r => r.json()).then(j => JP.toast(j.message || 'Resume saved'));
}

function addSkillTag() {
    const input = document.getElementById('newSkill');
    const val = input.value.trim();
    if (!val) return;
    document.getElementById('skillsTags').insertAdjacentHTML('beforeend',
        `<span class="skill-chip editable">${JP.escape(val)} <i class="bi bi-x" onclick="this.parentElement.remove();collectAndPreview()"></i></span>`);
    input.value = '';
    collectAndPreview();
}

function expRow(i) {
    return `<div class="exp-item border rounded p-3 mb-3">
        <div class="d-flex justify-content-end mb-2"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.exp-item').remove();collectAndPreview()"><i class="bi bi-trash"></i></button></div>
        <div class="row g-2">
            <div class="col-md-6"><input class="form-control form-control-sm field" data-section="experience" data-index="${i}" data-field="title" placeholder="Job title"></div>
            <div class="col-md-6"><input class="form-control form-control-sm field" data-section="experience" data-index="${i}" data-field="company" placeholder="Company"></div>
            <div class="col-md-3"><input class="form-control form-control-sm field" data-section="experience" data-index="${i}" data-field="start" placeholder="Start"></div>
            <div class="col-md-3"><input class="form-control form-control-sm field" data-section="experience" data-index="${i}" data-field="end" placeholder="End"></div>
            <div class="col-12"><textarea class="form-control form-control-sm field" data-section="experience" data-index="${i}" data-field="description" rows="2" placeholder="Description"></textarea></div>
        </div></div>`;
}
function addExp() {
    document.getElementById('expContainer').insertAdjacentHTML('beforeend', expRow(expIndex++));
    bindFields(); collectAndPreview();
}
function eduRow(i) {
    return `<div class="edu-item border rounded p-3 mb-3">
        <div class="d-flex justify-content-end mb-2"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.edu-item').remove();collectAndPreview()"><i class="bi bi-trash"></i></button></div>
        <div class="row g-2">
            <div class="col-md-6"><input class="form-control form-control-sm field" data-section="education" data-index="${i}" data-field="degree" placeholder="Degree"></div>
            <div class="col-md-6"><input class="form-control form-control-sm field" data-section="education" data-index="${i}" data-field="institution" placeholder="Institution"></div>
            <div class="col-md-4"><input class="form-control form-control-sm field" data-section="education" data-index="${i}" data-field="field" placeholder="Field of study"></div>
            <div class="col-md-4"><input class="form-control form-control-sm field" data-section="education" data-index="${i}" data-field="year" placeholder="Year"></div>
            <div class="col-md-4"><input class="form-control form-control-sm field" data-section="education" data-index="${i}" data-field="grade" placeholder="Grade / CGPA"></div>
        </div></div>`;
}
function addEdu() {
    document.getElementById('eduContainer').insertAdjacentHTML('beforeend', eduRow(eduIndex++));
    bindFields(); collectAndPreview();
}
function projRow(i) {
    return `<div class="project-item border rounded p-3 mb-3">
        <div class="d-flex justify-content-end mb-2"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.project-item').remove();collectAndPreview()"><i class="bi bi-trash"></i></button></div>
        <div class="row g-2">
            <div class="col-md-6"><input class="form-control form-control-sm field" data-section="projects" data-index="${i}" data-field="title" placeholder="Project title"></div>
            <div class="col-md-6"><input class="form-control form-control-sm field" data-section="projects" data-index="${i}" data-field="url" placeholder="Project URL"></div>
            <div class="col-12"><textarea class="form-control form-control-sm field" data-section="projects" data-index="${i}" data-field="description" rows="2" placeholder="Description"></textarea></div>
        </div></div>`;
}
function addProject() {
    document.getElementById('projectContainer').insertAdjacentHTML('beforeend', projRow(projIndex++));
    bindFields(); collectAndPreview();
}
function certRow(i) {
    return `<div class="cert-item border rounded p-3 mb-3">
        <div class="d-flex justify-content-end mb-2"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.cert-item').remove();collectAndPreview()"><i class="bi bi-trash"></i></button></div>
        <div class="row g-2">
            <div class="col-md-6"><input class="form-control form-control-sm field" data-section="certifications" data-index="${i}" data-field="name" placeholder="Certification name"></div>
            <div class="col-md-6"><input class="form-control form-control-sm field" data-section="certifications" data-index="${i}" data-field="organization" placeholder="Issuing organization"></div>
            <div class="col-md-6"><input class="form-control form-control-sm field" data-section="certifications" data-index="${i}" data-field="year" placeholder="Year"></div>
        </div></div>`;
}
function addCert() {
    document.getElementById('certContainer').insertAdjacentHTML('beforeend', certRow(certIndex++));
    bindFields(); collectAndPreview();
}
function bindFields() {
    document.querySelectorAll('.field:not([data-bound])').forEach(el => {
        el.dataset.bound = '1';
        el.addEventListener('input', () => { clearTimeout(saveTimer); saveTimer = setTimeout(collectAndPreview, 800); });
    });
}
</script>
@endpush
