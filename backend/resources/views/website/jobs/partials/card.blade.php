{{-- Naukri-style compact job row. Expects: $job, optional $cardCol, $savedJobIds, $isSaved --}}
@php
    $isSavedJob = isset($isSaved) ? $isSaved : in_array($job->id, $savedJobIds ?? []);
    $jlogo = \App\Support\CardArt::for($job->company?->name ?? $job->title);
@endphp
<div class="{{ $cardCol ?? 'col-12' }} d-flex">
    <div class="nk-job-row w-100">
        <a href="{{ route('jobs.show', $job) }}" class="nk-job-row-link">
            <div class="nk-job-logo">
                @if($job->company?->logo)
                    <img src="{{ asset('storage/'.$job->company->logo) }}" alt="{{ $job->company->name }} logo" loading="lazy">
                @else
                    <span class="ini" style="background: {{ $jlogo['gradient'] }}">{{ strtoupper(substr($job->company?->name ?? $job->title, 0, 1)) }}</span>
                @endif
            </div>
            <div class="nk-job-main">
                <div class="nk-job-title">
                    {{ $job->title }}
                    @if($job->company?->verification_status === 'verified')<i class="bi bi-patch-check-fill verified" title="Verified company"></i>@endif
                </div>
                <div class="nk-job-sub">
                    @if($job->company)<span>{{ $job->company->name }}</span>@endif
                    @if($job->location)<span><i class="bi bi-geo-alt"></i>{{ $job->location }}</span>@endif
                    @if($job->experienceLevel?->name)<span><i class="bi bi-briefcase"></i>{{ $job->experienceLevel->name }}</span>@endif
                    @if($job->jobType?->name)<span><i class="bi bi-clock"></i>{{ $job->jobType->name }}</span>@endif
                    @if($job->workMode?->name)<span><i class="bi bi-laptop"></i>{{ $job->workMode->name }}</span>@endif
                    <span><i class="bi bi-clock-history"></i>{{ $job->published_at?->diffForHumans() }}</span>
                </div>
            </div>
            <div class="nk-job-side">
                <div class="nk-job-salary">{{ $job->formatted_salary ?? '' }}</div>
                <div class="nk-job-tags">
                    @if($job->is_featured)<span class="nk-tag featured">Featured</span>@endif
                    @if($job->is_remote)<span class="nk-tag remote">Remote</span>@endif
                    @if($job->is_fresher_friendly)<span class="nk-tag fresher">Fresher</span>@endif
                    @if($job->is_internship)<span class="nk-tag intern">Internship</span>@endif
                </div>
            </div>
        </a>
        @auth
        <button class="nk-save-btn save-btn" data-job="{{ $job->id }}"
                data-save-url="{{ route('jobs.save', $job) }}" data-unsave-url="{{ route('jobs.unsave', $job) }}"
                data-saved="{{ $isSavedJob ? 'true' : 'false' }}" title="{{ $isSavedJob ? 'Unsave' : 'Save' }} job">
            <i class="bi {{ $isSavedJob ? 'bi-bookmark-fill' : 'bi-bookmark' }}"></i>
        </button>
        @endauth
    </div>
</div>
