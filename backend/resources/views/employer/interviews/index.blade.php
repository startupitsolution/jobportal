@extends('layouts.dashboard')
@section('title', 'Interviews')
@section('sidebar', 'partials.sidebar-employer')
@section('page_title', 'Interviews')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Interviews</li>
@endsection

@php
    $company = auth()->user()->company();
    $schedulableApplications = \App\Models\JobApplication::with(['job', 'candidate'])
        ->whereHas('job', fn ($q) => $q->where('company_id', $company->id))
        ->whereNotIn('status', ['rejected', 'withdrawn', 'hired'])
        ->latest('applied_at')->take(100)->get();
    $statusLabels = ['scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
    $typeIcons = ['phone' => 'bi-telephone', 'online' => 'bi-camera-video', 'in_person' => 'bi-people'];
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Interviews</h4>
        <p class="text-muted mb-0">Schedule, manage and review candidate interviews.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#scheduleInterviewModal">
        <i class="bi bi-plus me-1"></i>Schedule Interview
    </button>
</div>

{{-- Upcoming interviews --}}
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-calendar-event me-2"></i>Upcoming</h6>
        <span class="badge bg-primary-subtle text-primary">{{ $upcoming->count() }}</span>
    </div>
    @if($upcoming->isNotEmpty())
    <div class="list-group list-group-flush">
        @foreach($upcoming as $iv)
        <div class="list-group-item d-flex align-items-center gap-3">
            <div class="candidate-avatar sm bg-primary-subtle text-primary"><i class="bi {{ $typeIcons[$iv->type] ?? 'bi-calendar-event' }}"></i></div>
            <div class="flex-grow-1">
                <div class="fw-semibold">{{ $iv->application->candidate->name ?? 'Candidate' }}
                    <span class="text-muted fw-normal">· {{ $iv->application->job->title ?? 'Job' }}</span>
                </div>
                <div class="text-muted small">
                    {{ $iv->scheduled_at->format('D, d M Y · h:i A') }}
                    @if($iv->type) · {{ ucfirst(str_replace('_', ' ', $iv->type)) }}@endif
                    @if($iv->location) · {{ $iv->location }}@endif
                </div>
                @if($iv->meeting_link)
                <a href="{{ $iv->meeting_link }}" target="_blank" class="small text-decoration-none"><i class="bi bi-box-arrow-up-right me-1"></i>Join meeting</a>
                @endif
            </div>
            <span class="status-badge status-{{ $iv->status }}"><i class="bi bi-{{ $iv->status === 'completed' ? 'check-circle' : ($iv->status === 'cancelled' ? 'x-circle' : 'calendar-event') }}"></i> {{ $statusLabels[$iv->status] ?? ucfirst($iv->status) }}</span>
            <button class="icon-btn" title="Cancel interview"
                onclick="event.preventDefault(); if(confirm('Cancel this interview? The candidate will not be notified.')) this.nextElementSibling.submit();">
                <i class="bi bi-x-lg text-danger"></i>
            </button>
            <form method="POST" action="{{ route('employer.interviews.cancel', $iv) }}" class="d-none">@csrf</form>
        </div>
        @endforeach
    </div>
    @else
    <div class="empty-state py-4"><i class="bi bi-calendar-x"></i><p class="small mb-0">No upcoming interviews scheduled.</p></div>
    @endif
</div>

{{-- All interviews --}}
<div class="card">
    <div class="card-header"><h6 class="mb-0">All Interviews</h6></div>
    <div class="card-body p-0">
        {{-- Status filter --}}
        <div class="px-3 pt-3">
            <div class="btn-group btn-group-sm">
                <a href="{{ route('employer.interviews.index') }}" class="btn {{ !request('status') ? 'btn-primary' : 'btn-outline-primary' }}">All</a>
                @foreach(['scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $s => $label)
                <a href="{{ route('employer.interviews.index', ['status' => $s]) }}" class="btn {{ request('status') === $s ? 'btn-primary' : 'btn-outline-primary' }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Candidate</th><th>Job</th><th>Scheduled</th><th>Type</th><th>Status</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($interviews as $iv)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $iv->application->candidate->name ?? '—' }}</div>
                            <div class="text-muted small">{{ $iv->application->candidate->email ?? '' }}</div>
                        </td>
                        <td>{{ $iv->application->job->title ?? '—' }}</td>
                        <td>
                            {{ $iv->scheduled_at->format('d M Y, h:i A') }}
                            @if($iv->scheduled_at->isPast() && $iv->status === 'scheduled')<span class="badge bg-warning-subtle text-warning">Past</span>@endif
                        </td>
                        <td>{{ ucfirst(str_replace('_', ' ', $iv->type ?? '—')) }}</td>
                        <td><span class="status-badge status-{{ $iv->status }}"><i class="bi bi-{{ $iv->status === 'completed' ? 'check-circle' : ($iv->status === 'cancelled' ? 'x-circle' : 'calendar-event') }}"></i> {{ $statusLabels[$iv->status] ?? ucfirst($iv->status) }}</span></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                @if($iv->status !== 'cancelled')
                                <button class="btn btn-sm btn-outline-primary" title="Edit"
                                    data-bs-toggle="modal" data-bs-target="#editInterviewModal"
                                    data-action="{{ route('employer.interviews.update', $iv) }}"
                                    data-type="{{ $iv->type }}"
                                    data-scheduled="{{ $iv->scheduled_at->format('Y-m-d\TH:i') }}"
                                    data-duration="60"
                                    data-location="{{ $iv->location }}"
                                    data-link="{{ $iv->meeting_link }}"
                                    data-instructions="{{ $iv->instructions }}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger" title="Cancel"
                                    onclick="if(confirm('Cancel this interview?')) this.nextElementSibling.submit();">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                                <form method="POST" action="{{ route('employer.interviews.cancel', $iv) }}" class="d-none">@csrf</form>
                                @endif
                                @if($iv->status !== 'cancelled')
                                <button class="btn btn-sm btn-outline-success" title="Record feedback"
                                    data-bs-toggle="modal" data-bs-target="#feedbackModal"
                                    data-action="{{ route('employer.interviews.feedback', $iv) }}">
                                    <i class="bi bi-chat-square-text"></i>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state py-4"><i class="bi bi-calendar-x"></i><p class="small mb-2">No interviews found.</p><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#scheduleInterviewModal"><i class="bi bi-plus-lg me-1"></i>Schedule Interview</button></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($interviews->hasPages())
    <div class="card-footer">{{ $interviews->links() }}</div>
    @endif
</div>

{{-- Schedule interview modal --}}
<div class="modal fade" id="scheduleInterviewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('employer.interviews.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Schedule Interview</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Application <span class="text-danger">*</span></label>
                        <select name="application_id" class="form-select" required>
                            <option value="">Select an application…</option>
                            @foreach($schedulableApplications as $app)
                            <option value="{{ $app->id }}" {{ (string) old('application_id') === (string) $app->id ? 'selected' : '' }}>
                                {{ $app->candidate->name ?? 'Candidate' }} — {{ $app->job->title ?? 'Job' }}
                            </option>
                            @endforeach
                        </select>
                        @error('application_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Type <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            @foreach(['phone' => 'Phone', 'online' => 'Online', 'in_person' => 'In Person'] as $v => $l)
                            <option value="{{ $v }}" {{ old('type') === $v ? 'selected' : '' }}>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Scheduled At <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="scheduled_at" class="form-control" value="{{ old('scheduled_at') }}" required>
                        @error('scheduled_at')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Location</label>
                        <input name="location" class="form-control" value="{{ old('location') }}" placeholder="Office address">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Meeting Link</label>
                        <input type="url" name="meeting_link" class="form-control" value="{{ old('meeting_link') }}" placeholder="https://…">
                        @error('meeting_link')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Interviewer Name</label>
                        <input name="interviewer_name" class="form-control" value="{{ old('interviewer_name', auth()->user()->name) }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Instructions for Candidate</label>
                        <textarea name="instructions" class="form-control" rows="3" placeholder="What to bring, who to ask for, etc.">{{ old('instructions') }}</textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary"><i class="bi bi-calendar-plus me-1"></i>Schedule & Notify</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit interview modal (shared, populated via JS) --}}
<div class="modal fade" id="editInterviewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" id="editInterviewForm" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header"><h5 class="modal-title">Edit Interview</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Type <span class="text-danger">*</span></label>
                        <select name="type" id="editType" class="form-select" required>
                            @foreach(['phone' => 'Phone', 'online' => 'Online', 'in_person' => 'In Person'] as $v => $l)
                            <option value="{{ $v }}">{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Scheduled At <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="scheduled_at" id="editScheduledAt" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Location</label>
                        <input name="location" id="editLocation" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Meeting Link</label>
                        <input type="url" name="meeting_link" id="editMeetingLink" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Instructions for Candidate</label>
                        <textarea name="instructions" id="editInstructions" class="form-control" rows="3"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

{{-- Feedback modal (shared, populated via JS) --}}
<div class="modal fade" id="feedbackModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="feedbackForm" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Interview Feedback</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Rating <span class="text-danger">*</span></label>
                    <select name="rating" class="form-select" required>
                        <option value="">Select rating…</option>
                        <option value="5">5 — Excellent</option>
                        <option value="4">4 — Good</option>
                        <option value="3">3 — Average</option>
                        <option value="2">2 — Below expectations</option>
                        <option value="1">1 — Poor</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Recommendation <span class="text-danger">*</span></label>
                    <select name="recommendation" class="form-select" required>
                        <option value="">Select…</option>
                        <option value="strong_yes">Strong Yes</option>
                        <option value="yes">Yes</option>
                        <option value="maybe">Maybe</option>
                        <option value="no">No</option>
                        <option value="strong_no">Strong No</option>
                    </select>
                </div>
                <div class="mb-1">
                    <label class="form-label">Comments</label>
                    <textarea name="comments" class="form-control" rows="4" placeholder="Strengths, concerns, notes for the hiring team…"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-success"><i class="bi bi-check2 me-1"></i>Submit Feedback</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var editModal = document.getElementById('editInterviewModal');
    if (editModal) {
        editModal.addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            document.getElementById('editInterviewForm').action = btn.dataset.action;
            document.getElementById('editType').value = btn.dataset.type || 'online';
            document.getElementById('editScheduledAt').value = btn.dataset.scheduled || '';
            document.getElementById('editLocation').value = btn.dataset.location || '';
            document.getElementById('editMeetingLink').value = btn.dataset.link || '';
            document.getElementById('editInstructions').value = btn.dataset.instructions || '';
        });
    }
    var feedbackModal = document.getElementById('feedbackModal');
    if (feedbackModal) {
        feedbackModal.addEventListener('show.bs.modal', function (e) {
            document.getElementById('feedbackForm').action = e.relatedTarget.dataset.action;
        });
    }
});
</script>
@endpush
