<a href="{{ route('jobs.show', $job) }}" class="job-mini-card">
    <div class="job-company-logo sm flex-shrink-0">
        @if($job->company?->logo)
            <img src="{{ asset('storage/'.$job->company->logo) }}" alt="{{ $job->company->name }} logo" loading="lazy">
        @else
            <div class="logo-fallback" style="background: {{ \App\Support\CardArt::bg($job->company?->name ?? $job->title) }}">{{ strtoupper(substr($job->company?->name ?? 'C', 0, 1)) }}</div>
        @endif
    </div>
    <div class="flex-grow-1 min-w-0">
        <div class="fw-semibold text-dark text-truncate">{{ $job->title }}</div>
        <div class="text-muted small text-truncate">{{ $job->company?->name }} · {{ $job->location }}</div>
        @if($job->formatted_salary)<div class="small fw-semibold text-success">{{ $job->formatted_salary }}</div>@endif
    </div>
    <i class="bi bi-chevron-right text-muted flex-shrink-0"></i>
</a>
