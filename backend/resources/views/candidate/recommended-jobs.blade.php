@extends('layouts.dashboard')
@section('title', 'Recommended Jobs')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'Recommended Jobs')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Recommended Jobs</li>
@endsection

@push('styles')
<style>.min-w-0{min-width:0}</style>
@endpush

@php $savedJobIds = auth()->user()->savedJobs()->pluck('jobs.id')->all(); @endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Recommended For You</h4>
        <p class="text-muted mb-0">Matched to the skills on your profile.</p>
    </div>
    <a href="{{ route('candidate.profile.edit') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil me-1"></i>Improve matches</a>
</div>

@if($jobs->isEmpty())
<div class="card"><div class="card-body">
    <div class="empty-state">
        <i class="bi bi-stars"></i>
        <h5>No recommendations yet</h5>
        <p>Add skills and experience to your profile for personalized job matches.</p>
        <div class="d-flex justify-content-center gap-2">
            <a href="{{ route('candidate.profile.edit') }}" class="btn btn-primary">Update Profile</a>
            <a href="{{ route('jobs.index') }}" class="btn btn-outline-primary">Browse All Jobs</a>
        </div>
    </div>
</div></div>
@else
<div class="job-list-v2">
    @foreach($jobs as $job)
        @include('website.jobs.partials.card', ['cardCol' => 'col-12'])
    @endforeach
</div>
<div class="mt-3 d-flex justify-content-center">{{ $jobs->links() }}</div>
@endif
@endsection
