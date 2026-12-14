{{-- Full-width horizontal job card for company profile --}}
<div class="cp-job-card {{ $job->is_featured ? 'featured' : '' }}">
    <div class="cp-job-logo">
        @if($job->company?->logo)
            <img src="{{ asset('storage/'.$job->company->logo) }}" alt="{{ $job->company->name }}">
        @else
            <div class="cp-job-logo-fallback" style="background: {{ \App\Support\CardArt::bg($job->company?->name ?? $job->title) }}">{{ strtoupper(substr($job->company?->name ?? 'C', 0, 1)) }}</div>
        @endif
    </div>

    <div class="cp-job-body">
        <div class="cp-job-top">
            <div class="cp-job-title-wrap">
                <a href="{{ route('jobs.show', $job) }}" class="cp-job-title">{{ $job->title }}</a>
                @if($job->is_featured)<span class="cp-badge cp-badge-featured">Featured</span>@endif
                @if($job->is_open ?? true)<span class="cp-badge cp-badge-hiring">Actively Hiring</span>@endif
            </div>
            @auth
            <button class="cp-save-btn save-btn {{ in_array($job->id, $savedJobIds ?? []) ? 'saved' : '' }}"
                    data-job="{{ $job->id }}"
                    data-save-url="{{ route('jobs.save', $job) }}"
                    data-unsave-url="{{ route('jobs.unsave', $job) }}"
                    data-saved="{{ in_array($job->id, $savedJobIds ?? []) ? 'true' : 'false' }}"
                    title="{{ in_array($job->id, $savedJobIds ?? []) ? 'Unsave job' : 'Save job' }}">
                <i class="bi {{ in_array($job->id, $savedJobIds ?? []) ? 'bi-bookmark-fill' : 'bi-bookmark' }}"></i>
            </button>
            @endauth
        </div>

        <div class="cp-job-company">
            {{ $job->company?->name }}
            @if($job->company?->verification_status === 'verified')<i class="bi bi-patch-check-fill cp-verified"></i>@endif
        </div>

        <div class="cp-job-meta">
            <span><i class="bi bi-geo-alt"></i>{{ $job->location }}</span>
            @if($job->workMode?->name)<span><i class="bi bi-laptop"></i>{{ $job->workMode->name }}</span>@endif
            @if($job->experienceLevel?->name)<span><i class="bi bi-briefcase"></i>{{ $job->experienceLevel->name }}</span>@endif
            @if($job->jobType?->name)<span><i class="bi bi-clock"></i>{{ $job->jobType->name }}</span>@endif
            @if($job->formatted_salary)<span class="cp-job-salary"><i class="bi bi-currency-rupee"></i>{{ $job->formatted_salary }}</span>@endif
        </div>

        @if($job->skills->count())
        <div class="cp-job-skills">
            @foreach($job->skills->take(5) as $skill)
                <span class="skill-chip sm">{{ $skill->name }}</span>
            @endforeach
            @if($job->skills->count() > 5)<span class="skill-chip sm">+{{ $job->skills->count() - 5 }}</span>@endif
        </div>
        @endif

        <div class="cp-job-footer">
            <span class="cp-job-posted"><i class="bi bi-clock-history"></i>{{ $job->published_at?->diffForHumans() }}</span>
            <div class="cp-job-actions">
                <a href="{{ route('jobs.show', $job) }}" class="btn btn-sm btn-outline-primary">View Details</a>
                @auth
                    @if(auth()->user()->isCandidate())
                    <form method="POST" action="{{ route('jobs.apply', $job) }}" class="d-inline">
                        @csrf
                        <button class="btn btn-sm btn-primary">Apply Now</button>
                    </form>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-primary">Apply Now</a>
                @endauth
            </div>
        </div>
    </div>
</div>
