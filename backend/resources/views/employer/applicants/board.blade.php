@extends('layouts.dashboard')
@section('title', 'Applicant Pipeline')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Applicant Pipeline')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('employer.applicants.index') }}">Applicants</a></li>
    <li class="breadcrumb-item active">Pipeline</li>
@endsection

@php
    // Pipeline column order mapped to real application statuses
    $columnOrder = ['applied', 'in_review', 'shortlisted', 'interview_scheduled', 'assessment', 'offered', 'hired', 'rejected', 'withdrawn'];
    $statuses = collect($statuses ?? [])->sortBy(fn ($s) => array_search($s, $columnOrder))->values()->all();
    $columnMeta = [
        'applied' => ['label' => 'Applied', 'icon' => 'bi-inbox', 'color' => '#64748B'],
        'in_review' => ['label' => 'In Review', 'icon' => 'bi-search', 'color' => '#F59E0B'],
        'shortlisted' => ['label' => 'Shortlisted', 'icon' => 'bi-star', 'color' => '#2447F5'],
        'interview_scheduled' => ['label' => 'Interview', 'icon' => 'bi-calendar-event', 'color' => '#7138ED'],
        'assessment' => ['label' => 'Assessment', 'icon' => 'bi-clipboard-check', 'color' => '#3B82F6'],
        'offered' => ['label' => 'Offered', 'icon' => 'bi-send', 'color' => '#0D9488'],
        'hired' => ['label' => 'Hired', 'icon' => 'bi-person-check', 'color' => '#22C55E'],
        'rejected' => ['label' => 'Rejected', 'icon' => 'bi-x-circle', 'color' => '#EF4444'],
        'withdrawn' => ['label' => 'Withdrawn', 'icon' => 'bi-box-arrow-left', 'color' => '#94A3B8'],
    ];
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1 fw-800">Applicant Pipeline</h4>
        <p class="text-muted mb-0">Move candidates through each hiring stage.</p>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <form method="GET" action="{{ route('employer.applicants.board') }}" class="d-flex">
            <select name="job_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All jobs</option>
                @foreach($jobs as $job)
                    <option value="{{ $job->id }}" {{ request('job_id') == $job->id ? 'selected' : '' }}>{{ $job->title }}</option>
                @endforeach
            </select>
        </form>
        <a href="{{ route('employer.applicants.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list me-1"></i>List View</a>
    </div>
</div>

<div class="kanban-board">
    @foreach($statuses as $status)
        @php
            $apps = $applications->get($status, collect());
            $meta = $columnMeta[$status] ?? ['label' => str_replace('_',' ',$status), 'icon' => 'bi-tag', 'color' => '#64748B'];
        @endphp
        <div class="kanban-col">
            <h6 class="d-flex justify-content-between align-items-center">
                <span class="d-flex align-items-center gap-2">
                    <i class="bi {{ $meta['icon'] }}" style="color:{{ $meta['color'] }}"></i>{{ $meta['label'] }}
                </span>
                <span class="badge bg-light text-dark border">{{ $apps->count() }}</span>
            </h6>
            @forelse($apps as $app)
                <div class="kanban-card">
                    <a href="{{ route('employer.applicants.show', $app) }}" class="text-decoration-none text-body d-block">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <div class="candidate-avatar sm">
                                @if($app->candidate?->avatar)<img src="{{ asset('storage/'.$app->candidate->avatar) }}" alt="">@else{{ strtoupper(substr($app->candidate?->name ?? 'C',0,1)) }}@endif
                            </div>
                            <div class="fw-semibold text-truncate">{{ $app->candidate?->name ?? 'Candidate' }}</div>
                        </div>
                        <div class="text-muted small mb-1"><i class="bi bi-briefcase me-1"></i>{{ $app->job?->title }}</div>
                        <div class="text-muted xsmall"><i class="bi bi-clock me-1"></i>{{ $app->applied_at?->diffForHumans() ?? $app->applied_at?->format('d M Y') }}</div>
                    </a>
                    <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                        <a href="{{ route('employer.applicants.show', $app) }}" class="btn btn-sm btn-outline-primary py-0 px-2"><i class="bi bi-eye"></i></a>
                        <form method="POST" action="{{ route('employer.applicants.status', $app) }}" class="d-flex gap-1">
                            @csrf
                            <select name="status" class="form-select form-select-sm" style="width:auto;font-size:.75rem" onchange="if(this.value !== '{{ $app->status }}'){ this.form.submit(); }">
                                @foreach($statuses as $s)
                                    <option value="{{ $s }}" {{ $app->status === $s ? 'selected' : '' }}>{{ $columnMeta[$s]['label'] ?? str_replace('_',' ',$s) }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted small py-4"><i class="bi bi-inbox d-block fs-4 mb-1"></i>No applications</div>
            @endforelse
        </div>
    @endforeach
</div>

<p class="text-muted xsmall mt-2 mb-0"><i class="bi bi-info-circle me-1"></i>Use the stage dropdown on each card to move a candidate. Changes are recorded in the application's timeline and the candidate is notified.</p>
@endsection
