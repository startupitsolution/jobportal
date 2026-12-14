@extends('layouts.dashboard')
@section('title', 'Interviews')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'Interviews')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Interviews</li>
@endsection

@push('styles')
<style>.min-w-0{min-width:0}</style>
@endpush

@php
    $ivStatus = [
        'scheduled' => ['bi-calendar-event', 'Scheduled'],
        'rescheduled' => ['bi-arrow-repeat', 'Rescheduled'],
        'completed' => ['bi-check-circle', 'Completed'],
        'cancelled' => ['bi-x-circle', 'Cancelled'],
        'no_show' => ['bi-person-x', 'No Show'],
    ];
@endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Interviews</h4>
        <p class="text-muted mb-0">Prepare for your upcoming rounds and review past ones.</p>
    </div>
    <span class="badge badge-soft-primary fs-6">{{ $upcoming->count() }} upcoming</span>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-camera-video me-2 text-primary"></i>All Interviews</h6></div>
            <div class="card-body">
                @forelse($interviews as $iv)
                @php $meta = $ivStatus[$iv->status] ?? ['bi-circle', ucfirst(str_replace('_',' ',$iv->status))]; @endphp
                <div class="interview-item">
                    <div class="interview-date"><div class="d">{{ $iv->scheduled_at->format('d') }}</div><div class="m">{{ $iv->scheduled_at->format('M') }}</div></div>
                    <div class="flex-grow-1 min-w-0">
                        <a href="{{ route('candidate.applications.show', $iv->application) }}" class="fw-semibold text-decoration-none text-dark">{{ $iv->title ?: $iv->application->job->title }}</a>
                        <div class="text-muted small">{{ $iv->application->job->company?->name }} · {{ ucfirst(str_replace('_',' ',$iv->type)) }} round</div>
                        <div class="text-muted xsmall">
                            <i class="bi bi-clock me-1"></i>{{ $iv->scheduled_at->format('h:i A') }}{{ $iv->timezone ? ' ' . $iv->timezone : '' }}
                            @if($iv->location)<span class="ms-2"><i class="bi bi-geo-alt me-1"></i>{{ $iv->location }}</span>@endif
                            @if($iv->interviewer_name)<span class="ms-2"><i class="bi bi-person me-1"></i>{{ $iv->interviewer_name }}</span>@endif
                        </div>
                        @if($iv->instructions)<div class="text-muted xsmall mt-1"><i class="bi bi-info-circle me-1"></i>{{ Str::limit($iv->instructions, 120) }}</div>@endif
                        @if($iv->meeting_link && in_array($iv->status, ['scheduled','rescheduled']))
                            <a href="{{ $iv->meeting_link }}" target="_blank" rel="noopener" class="small fw-semibold mt-1 d-inline-block"><i class="bi bi-box-arrow-up-right me-1"></i>Join meeting</a>
                        @endif
                    </div>
                    <span class="status-badge status-{{ $iv->status }} flex-shrink-0"><i class="bi {{ $meta[0] }}"></i>{{ $meta[1] }}</span>
                </div>
                @empty
                <div class="empty-state">
                    <i class="bi bi-camera-video"></i>
                    <h5>No interviews yet</h5>
                    <p>When employers schedule interviews, they'll appear here.</p>
                    <a href="{{ route('candidate.applications.index') }}" class="btn btn-outline-primary btn-sm">View Applications</a>
                </div>
                @endforelse
            </div>
        </div>
        <div class="mt-3 d-flex justify-content-center">{{ $interviews->links() }}</div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-calendar-check me-2 text-primary"></i>Upcoming</h6></div>
            <div class="card-body">
                @forelse($upcoming as $iv)
                <div class="interview-item">
                    <div class="interview-date"><div class="d">{{ $iv->scheduled_at->format('d') }}</div><div class="m">{{ $iv->scheduled_at->format('M') }}</div></div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold text-truncate">{{ $iv->title ?: $iv->application->job->title }}</div>
                        <div class="text-muted small text-truncate">{{ $iv->application->job->company?->name }}</div>
                        <div class="text-muted xsmall">{{ $iv->scheduled_at->format('h:i A') }} · {{ ucfirst(str_replace('_',' ',$iv->type)) }}</div>
                    </div>
                </div>
                @empty
                <div class="empty-state py-4"><i class="bi bi-calendar-x"></i><p class="mb-0 small">Nothing scheduled right now.</p></div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
