@extends('layouts.dashboard')
@section('title', 'Website Branding')
@section('page_title', 'Website Branding')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item"><a href="{{ route('admin.settings.index') }}">Settings</a></li>
<li class="breadcrumb-item active">Branding</li>
@endsection

@php
    $s = fn (string $key) => old($key, $settings->get($key)?->value);
    $logo = $settings->get('site_logo')?->value;
    $favicon = $settings->get('site_favicon')?->value;
@endphp

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-palette me-2"></i>Website Branding</h6>
                <a href="{{ route('admin.settings.index') }}" class="btn btn-sm btn-outline-secondary">All Settings</a>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.website.branding.update') }}" enctype="multipart/form-data">
                    @csrf

                    <h6 class="text-muted text-uppercase xsmall mb-3">Identity</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Site Name <span class="text-danger">*</span></label>
                            <input type="text" name="site_name" class="form-control" maxlength="100" value="{{ $s('site_name') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tagline</label>
                            <input type="text" name="site_tagline" class="form-control" maxlength="150" value="{{ $s('site_tagline') }}">
                        </div>
                    </div>

                    <h6 class="text-muted text-uppercase xsmall mb-3">Colors</h6>
                    <div class="row g-3 mb-4">
                        @foreach(['primary_color' => 'Primary', 'secondary_color' => 'Secondary', 'accent_color' => 'Accent'] as $key => $label)
                        <div class="col-md-4">
                            <label class="form-label">{{ $label }} Color</label>
                            <div class="input-group">
                                <input type="color" class="form-control form-control-color" value="{{ $s($key) ?: '#7138ED' }}" oninput="this.nextElementSibling.value = this.value">
                                <input type="text" name="{{ $key }}" class="form-control" maxlength="10" value="{{ $s($key) }}" placeholder="#7138ED">
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <h6 class="text-muted text-uppercase xsmall mb-3">Assets</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Site Logo</label>
                            @if($logo)
                            <div class="mb-2"><img src="{{ asset('storage/' . $logo) }}" alt="Logo" style="max-height:48px"></div>
                            @endif
                            <input type="file" name="site_logo" class="form-control" accept="image/*">
                            <div class="form-text">PNG/SVG recommended, max 1MB.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Favicon</label>
                            @if($favicon)
                            <div class="mb-2"><img src="{{ asset('storage/' . $favicon) }}" alt="Favicon" style="max-height:32px"></div>
                            @endif
                            <input type="file" name="site_favicon" class="form-control" accept="image/*">
                            <div class="form-text">ICO/PNG, max 512KB.</div>
                        </div>
                    </div>

                    <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Branding</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
