@extends('layouts.dashboard')
@section('title', 'Resumes')
@section('page_title', 'Resumes')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Resumes</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Candidate Resumes</h4>
        <p class="text-muted mb-0">Browse resume builder output across all candidates.</p>
    </div>
    <a href="{{ route('admin.resume-templates.index') }}" class="btn btn-outline-primary"><i class="bi bi-palette me-1"></i>Templates</a>
</div>

{{-- Stats --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-file-earmark-person"></i></div>
            <div><div class="kpi-value">{{ $stats['total'] ?? 0 }}</div><div class="kpi-label">Total Resumes</div></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="kpi-icon bg-success-subtle text-success"><i class="bi bi-star-fill"></i></div>
            <div><div class="kpi-value">{{ $stats['primary'] ?? 0 }}</div><div class="kpi-label">Primary Resumes</div></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="kpi-icon bg-info-subtle text-info"><i class="bi bi-download"></i></div>
            <div><div class="kpi-value">{{ $stats['downloads'] ?? 0 }}</div><div class="kpi-label">Total Downloads</div></div>
        </div>
    </div>
</div>

{{-- Search --}}
<form method="GET" action="{{ route('admin.resumes.index') }}" class="card mb-4">
    <div class="card-body py-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small mb-1">Search</label>
                <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="Candidate name or email">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-search me-1"></i>Search</button>
                <a href="{{ route('admin.resumes.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Candidate</th><th>Title</th><th>Template</th><th>Completeness</th><th>Status</th><th>Updated</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($resumes as $resume)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $resume->user?->name ?? 'Unknown' }}</div>
                            <div class="text-muted small">{{ $resume->user?->email }}</div>
                        </td>
                        <td>{{ $resume->title }}</td>
                        <td>{{ $resume->template?->name ?? '—' }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height:6px;min-width:80px">
                                    <div class="progress-bar" style="width: {{ $resume->completeness ?? 0 }}%"></div>
                                </div>
                                <span class="small text-muted">{{ $resume->completeness ?? 0 }}%</span>
                            </div>
                        </td>
                        <td>
                            @if($resume->is_primary)<span class="badge bg-primary me-1">Primary</span>@endif
                            <span class="badge {{ $resume->is_draft ? 'bg-secondary-subtle text-secondary' : 'bg-success-subtle text-success' }}">{{ $resume->is_draft ? 'Draft' : 'Complete' }}</span>
                        </td>
                        <td>{{ $resume->updated_at?->diffForHumans() }}</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#resumeModal{{ $resume->id }}"><i class="bi bi-eye"></i> View</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-5">
                        <i class="bi bi-file-earmark-person display-4 d-block mb-2"></i>
                        No resumes found.
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($resumes->hasPages())
    <div class="card-footer">{{ $resumes->links() }}</div>
    @endif
</div>

{{-- Per-resume preview modals --}}
@foreach($resumes as $resume)
    @php
        $content = $resume->content ? (is_string($resume->content) ? json_decode($resume->content, true) : $resume->content) : null;
        $personal = $content['personal'] ?? [];
    @endphp
<div class="modal fade" id="resumeModal{{ $resume->id }}" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0">{{ $resume->title }}</h5>
                    <div class="text-muted small">{{ $resume->user?->name }} · {{ $resume->template?->name ?? 'No template' }}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @if($content)
                    @if(!empty($personal['name']) || !empty($personal['headline']))
                    <div class="mb-3 pb-3 border-bottom">
                        <div class="fw-bold fs-5">{{ $personal['name'] ?? $resume->user?->name }}</div>
                        @if(!empty($personal['headline']))<div class="text-muted">{{ $personal['headline'] }}</div>@endif
                        <div class="text-muted small">
                            @if(!empty($personal['email'])){{ $personal['email'] }}@endif
                            @if(!empty($personal['phone'])) · {{ $personal['phone'] }}@endif
                            @if(!empty($personal['location'])) · {{ $personal['location'] }}@endif
                        </div>
                    </div>
                    @endif

                    @if(!empty($content['summary']))
                    <h6>Summary</h6>
                    <p class="text-muted">{{ $content['summary'] }}</p>
                    @endif

                    @if(!empty($content['experience']) && is_array($content['experience']))
                    <h6>Experience</h6>
                    @foreach($content['experience'] as $exp)
                    <div class="mb-2">
                        <div class="fw-semibold">{{ $exp['title'] ?? '' }}{{ !empty($exp['company']) ? ' — '.$exp['company'] : '' }}</div>
                        <div class="text-muted small">{{ $exp['start'] ?? '' }} – {{ $exp['end'] ?? '' }}</div>
                        @if(!empty($exp['description']))<div class="small">{{ $exp['description'] }}</div>@endif
                    </div>
                    @endforeach
                    @endif

                    @if(!empty($content['education']) && is_array($content['education']))
                    <h6>Education</h6>
                    @foreach($content['education'] as $edu)
                    <div class="mb-2">
                        <div class="fw-semibold">{{ $edu['degree'] ?? '' }}{{ !empty($edu['institution']) ? ' — '.$edu['institution'] : '' }}</div>
                        <div class="text-muted small">{{ collect([$edu['field'] ?? null, $edu['year'] ?? null, $edu['grade'] ?? null])->filter()->implode(' · ') }}</div>
                    </div>
                    @endforeach
                    @endif

                    @if(!empty($content['skills']) && is_array($content['skills']))
                    <h6>Skills</h6>
                    <div>@foreach($content['skills'] as $skill)<span class="badge bg-secondary-subtle text-secondary me-1 mb-1">{{ $skill }}</span>@endforeach</div>
                    @endif

                    @if(!empty($content['projects']) && is_array($content['projects']))
                    <h6>Projects</h6>
                    @foreach($content['projects'] as $proj)
                    <div class="mb-2">
                        <div class="fw-semibold">{{ $proj['title'] ?? '' }}</div>
                        @if(!empty($proj['description']))<div class="small text-muted">{{ $proj['description'] }}</div>@endif
                    </div>
                    @endforeach
                    @endif

                    @if(!empty($content['certifications']) && is_array($content['certifications']))
                    <h6>Certifications</h6>
                    @foreach($content['certifications'] as $cert)
                    <div class="mb-2 small">
                        <span class="fw-semibold">{{ $cert['name'] ?? '' }}</span>
                        <span class="text-muted">{{ collect([$cert['organization'] ?? null, $cert['year'] ?? null])->filter()->implode(' · ') }}</span>
                    </div>
                    @endforeach
                    @endif
                @else
                    <p class="text-muted mb-0">This resume has no structured content yet.</p>
                @endif
            </div>
            <div class="modal-footer">
                <div class="text-muted small me-auto">
                    {{ $resume->is_draft ? 'Draft' : 'Complete' }} · {{ $resume->completeness ?? 0 }}% complete · Updated {{ $resume->updated_at?->format('d M Y') }}
                </div>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endforeach
@endsection
