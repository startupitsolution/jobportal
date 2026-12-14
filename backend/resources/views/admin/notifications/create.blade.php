@extends('layouts.dashboard')
@section('title', 'Broadcast Notification')
@section('page_title', 'Broadcast Notification')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('admin.notifications.index') }}">Notifications</a></li>
<li class="breadcrumb-item active">Broadcast</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h6 class="mb-0"><i class="bi bi-megaphone me-2"></i>Compose Broadcast</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.notifications.send') }}" id="broadcastForm">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Template <span class="text-muted fw-normal">(optional — click to prefill)</span></label>
                        <select class="form-select" id="templateSelect">
                            <option value="">— Custom message —</option>
                            @foreach($templates as $t)
                            <option value="{{ $t->id }}" data-subject="{{ $t->subject }}" data-body="{{ $t->body }}">{{ $t->name }} ({{ $t->channel }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="titleInput" class="form-control" maxlength="200" value="{{ old('title') }}" required placeholder="e.g. Scheduled maintenance this weekend">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Message <span class="text-danger">*</span></label>
                        <textarea name="message" id="messageInput" class="form-control" rows="5" maxlength="2000" required placeholder="Write the notification body…">{{ old('message') }}</textarea>
                        <div class="form-text">Supports plain text. Keep it short — this appears in the user's notification feed.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Audience <span class="text-danger">*</span></label>
                        <select name="audience" id="audienceSelect" class="form-select" required>
                            <option value="all" {{ old('audience', 'all') === 'all' ? 'selected' : '' }}>All active users</option>
                            <option value="candidates" {{ old('audience') === 'candidates' ? 'selected' : '' }}>Candidates only</option>
                            <option value="employers" {{ old('audience') === 'employers' ? 'selected' : '' }}>Employers only</option>
                            <option value="specific" {{ old('audience') === 'specific' ? 'selected' : '' }}>Specific users (by ID)</option>
                        </select>
                    </div>

                    <div class="mb-3" id="userIdsWrap" style="display:none">
                        <label class="form-label">User IDs <span class="text-muted fw-normal">(comma-separated)</span></label>
                        <input type="text" id="userIdsInput" class="form-control" placeholder="12, 45, 78" value="{{ old('user_ids_text') }}">
                        <div class="form-text">Enter numeric user IDs separated by commas.</div>
                        <div id="userIdsHidden"></div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Action URL <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="text" name="action_url" class="form-control" maxlength="500" value="{{ old('action_url') }}" placeholder="/jobs or https://…">
                        <div class="form-text">Users clicking the notification will be taken to this link.</div>
                    </div>

                    <div class="alert alert-info small mb-3">
                        <i class="bi bi-info-circle me-1"></i>
                        Broadcasts are sent as in-app notifications to every matching active user. There is no undo — review the audience before sending.
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Send this notification to the selected audience?')"><i class="bi bi-send me-1"></i>Send Broadcast</button>
                        <a href="{{ route('admin.notifications.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const tpl = document.getElementById('templateSelect');
    const title = document.getElementById('titleInput');
    const message = document.getElementById('messageInput');
    const audience = document.getElementById('audienceSelect');
    const wrap = document.getElementById('userIdsWrap');
    const idsInput = document.getElementById('userIdsInput');
    const hidden = document.getElementById('userIdsHidden');
    const form = document.getElementById('broadcastForm');

    const templates = @json($templates->map(fn ($t) => ['subject' => $t->subject, 'body' => $t->body])->values());
    const opts = Array.from(tpl.options);

    tpl.addEventListener('change', function () {
        const idx = this.selectedIndex - 1; // skip placeholder
        if (idx >= 0 && templates[idx]) {
            const t = templates[idx];
            if (!title.value) title.value = t.subject || '';
            if (!message.value) message.value = t.body || '';
        }
    });

    function toggleUserIds() {
        wrap.style.display = audience.value === 'specific' ? '' : 'none';
    }
    audience.addEventListener('change', toggleUserIds);
    toggleUserIds();

    form.addEventListener('submit', function () {
        hidden.innerHTML = '';
        if (audience.value === 'specific') {
            idsInput.value.split(',').map(s => s.trim()).filter(s => /^\d+$/.test(s)).forEach(id => {
                const i = document.createElement('input');
                i.type = 'hidden'; i.name = 'user_ids[]'; i.value = id;
                hidden.appendChild(i);
            });
        }
    });
})();
</script>
@endpush
