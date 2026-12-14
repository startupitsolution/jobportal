@extends('layouts.dashboard')
@section('title', 'Settings')
@section('page_title', 'System Settings')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Settings</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-1">System Settings</h4>
        <p class="text-muted mb-0">Grouped configuration values. Changes apply immediately after saving.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.website.branding') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-palette me-1"></i>Branding</a>
        <form method="POST" action="{{ route('admin.cache.clear') }}" onsubmit="return confirm('Clear all application caches?')">
            @csrf
            <button class="btn btn-outline-warning btn-sm"><i class="bi bi-arrow-clockwise me-1"></i>Clear Cache</button>
        </form>
    </div>
</div>

@if($settings->isEmpty())
<div class="card"><div class="empty-state"><i class="bi bi-gear"></i><div>No settings configured yet.</div></div></div>
@else
<form method="POST" action="{{ route('admin.settings.update') }}">
    @csrf
    <div class="row g-4">
        @foreach($settings as $group => $items)
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h6 class="mb-0 text-capitalize"><i class="bi bi-sliders me-2"></i>{{ str_replace('_', ' ', $group) }}</h6>
                </div>
                <div class="card-body">
                    @foreach($items as $setting)
                    <div class="mb-3">
                        <label class="form-label" for="set-{{ $setting->id }}">
                            {{ ucwords(str_replace(['_', '.'], ' ', $setting->key)) }}
                            <span class="text-muted fw-normal xsmall">({{ $setting->key }})</span>
                        </label>
                        @if($setting->type === 'boolean')
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="{{ $setting->key }}" id="set-{{ $setting->id }}" value="1"
                                    {{ filter_var(old($setting->key, $setting->value), FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }}>
                            </div>
                        @elseif(in_array($setting->type, ['integer', 'int', 'float', 'decimal']))
                            <input type="number" step="any" class="form-control" name="{{ $setting->key }}" id="set-{{ $setting->id }}" value="{{ old($setting->key, $setting->value) }}">
                        @elseif(in_array($setting->type, ['textarea', 'html', 'longtext', 'text']))
                            <textarea class="form-control" name="{{ $setting->key }}" id="set-{{ $setting->id }}" rows="3">{{ old($setting->key, $setting->value) }}</textarea>
                        @elseif(in_array($setting->type, ['json', 'array']))
                            <textarea class="form-control font-monospace" name="{{ $setting->key }}" id="set-{{ $setting->id }}" rows="3">{{ old($setting->key, is_array($setting->value) ? json_encode($setting->value) : $setting->value) }}</textarea>
                        @else
                            <input type="text" class="form-control" name="{{ $setting->key }}" id="set-{{ $setting->id }}" value="{{ old($setting->key, $setting->value) }}">
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="d-flex gap-2 mt-2 mb-4">
        <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Settings</button>
    </div>
</form>
@endif
@endsection
