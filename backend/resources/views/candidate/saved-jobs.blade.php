@extends('layouts.dashboard')
@section('title', 'Saved Jobs')
@section('sidebar', 'partials.sidebar-candidate')
@section('page_title', 'Saved Jobs')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('candidate.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Saved Jobs</li>
@endsection

@push('styles')
<style>.min-w-0{min-width:0}</style>
@endpush

@php $savedJobIds = $savedJobs->pluck('id')->all(); @endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Saved Jobs</h4>
        <p class="text-muted mb-0">Jobs you bookmarked for later — click the bookmark to unsave.</p>
    </div>
    <a href="{{ route('jobs.index') }}" class="btn btn-primary"><i class="bi bi-search me-1"></i>Find Jobs</a>
</div>

@if($savedJobs->isEmpty())
<div class="card"><div class="card-body">
    <div class="empty-state">
        <i class="bi bi-bookmark-heart"></i>
        <h5>No saved jobs yet</h5>
        <p>Tap the bookmark icon on any job to save it here for quick access.</p>
        <a href="{{ route('jobs.index') }}" class="btn btn-primary">Browse Jobs</a>
    </div>
</div></div>
@else
<div class="job-list-v2">
    @foreach($savedJobs as $job)
        @include('website.jobs.partials.card', ['cardCol' => 'col-12'])
    @endforeach
</div>
<div class="mt-3 d-flex justify-content-center">{{ $savedJobs->links() }}</div>
@endif
@endsection
