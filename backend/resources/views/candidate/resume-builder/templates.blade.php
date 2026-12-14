@extends('layouts.dashboard')
@section('title', 'Choose a Template')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'Resume Templates')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('candidate.resume-builder.index') }}">Resume Builder</a></li>
    <li class="breadcrumb-item active">Templates</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Choose a Template</h4>
        <p class="text-muted mb-0">{{ $hasPremium ? 'You have access to all premium templates.' : 'Premium templates require an upgraded plan.' }}</p>
    </div>
    @if(!$hasPremium)
        <a href="{{ route('pricing') }}" class="btn btn-warning"><i class="bi bi-gem me-1"></i>Upgrade to Premium</a>
    @endif
</div>

@if($templates->isEmpty())
<div class="card"><div class="card-body text-center py-5">
    <i class="bi bi-grid display-4 text-muted"></i>
    <h5 class="mt-3">No templates available</h5>
    <p class="text-muted">Templates are being prepared. Please check back soon.</p>
</div></div>
@else
<div class="row g-4">
    @foreach($templates as $t)
    @php $locked = $t->is_premium && !$hasPremium; @endphp
    <div class="col-sm-6 col-lg-4 col-xl-3">
        <div class="template-card card h-100 {{ $locked ? 'opacity-75' : '' }}">
            <div class="template-preview position-relative p-0" style="height:190px;overflow:hidden">
                @if($t->preview_image)
                    <img src="{{ asset('storage/'.$t->preview_image) }}" alt="{{ $t->name }}" class="img-fluid w-100 h-100" style="object-fit:cover">
                @else
                    <div class="w-100 h-100 d-flex align-items-center justify-content-center" style="background:var(--gradient-soft)">
                        <i class="bi bi-file-earmark-person" style="font-size:2.6rem;color:#C9CDE0"></i>
                    </div>
                @endif
                @if($locked)
                <div class="template-lock"><i class="bi bi-lock-fill me-1"></i>Premium</div>
                @endif
            </div>
            <div class="template-body">
                <h6 class="mb-1 text-truncate">{{ $t->name }}</h6>
                @if($t->description)<p class="text-muted xsmall mb-2" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:clamp;overflow:hidden">{{ $t->description }}</p>@endif
                <div class="d-flex flex-wrap gap-1 mb-3">
                    @if($t->is_ats_friendly)<span class="badge badge-soft-success"><i class="bi bi-check2 me-1"></i>ATS Friendly</span>@endif
                    @if($t->is_premium)<span class="badge badge-soft-warning"><i class="bi bi-gem me-1"></i>Premium</span>@endif
                    @if($t->category)<span class="badge badge-soft-secondary">{{ $t->category }}</span>@endif
                </div>
                @if($locked)
                    <a href="{{ route('pricing') }}" class="btn btn-outline-warning w-100 btn-sm"><i class="bi bi-lock me-1"></i>Unlock with Premium</a>
                @else
                    <a href="{{ route('candidate.resume-builder.create', $t) }}" class="btn btn-primary w-100 btn-sm"><i class="bi bi-plus-lg me-1"></i>Use Template</a>
                @endif
            </div>
        </div>
    </div>
    @endforeach
</div>
@endif
@endsection
