@extends('layouts.dashboard')
@section('title', $label)
@section('page_title', $label . ' Management')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.master-data.index', 'categories') }}">Master Data</a></li>
    <li class="breadcrumb-item active">{{ $label }}</li>
@endsection

@php
    // Lookup of parent records for display (subcategories/states/cities/designations)
    $parentLookup = collect($meta['parents'] ?? [])->keyBy('id');
    $parentField = $meta['parent_field'] ?? null;
    $parentLabel = $meta['parent_label'] ?? 'Parent';
    $hasParent = isset($meta['parents']);
    $colspan = $hasParent ? 6 : 5;
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">{{ $label }}</h4>
        <p class="text-muted mb-0">Manage {{ strtolower($label) }} records</p>
    </div>
</div>

{{-- Type switcher --}}
<div class="card mb-4"><div class="card-body py-3">
    <div class="d-flex flex-wrap gap-2">
        @foreach($types as $key => $typeLabel)
        <a href="{{ route('admin.master-data.index', $key) }}" class="btn btn-sm {{ $type === $key ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $typeLabel }}</a>
        @endforeach
    </div>
</div></div>

{{-- Add item --}}
<div class="card mb-4"><div class="card-body">
    <h6 class="card-title mb-3">Add {{ rtrim($label, 's') }}</h6>
    <form method="POST" action="{{ route('admin.master-data.store', $type) }}" class="row g-2 align-items-end">
        @csrf
        <div class="col-md-{{ $hasParent ? '4' : '6' }}">
            <label class="form-label small mb-1">Name <span class="text-danger">*</span></label>
            <input name="name" class="form-control" required maxlength="150" placeholder="Enter name">
        </div>
        @if($hasParent)
        <div class="col-md-3">
            <label class="form-label small mb-1">{{ $parentLabel }}</label>
            <select name="parent_id" class="form-select">
                <option value="">None</option>
                @foreach($meta['parents'] as $parent)
                <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="col-md-2">
            <label class="form-label small mb-1">Sort Order</label>
            <input type="number" name="sort_order" class="form-control" value="0" min="0">
        </div>
        <div class="col-md-{{ $hasParent ? '3' : '4' }}">
            <button class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Add</button>
        </div>
    </form>
</div></div>

{{-- Items table --}}
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Name</th>
                        @if($hasParent)<th>{{ $parentLabel }}</th>@endif
                        <th>Slug</th>
                        <th>Sort</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                    <tr>
                        <td class="fw-semibold">{{ $item->name }}</td>
                        @if($hasParent)
                        <td class="text-muted small">{{ $parentLookup->get($item->{$parentField})?->name ?? '-' }}</td>
                        @endif
                        <td class="text-muted small">{{ $item->slug ?? '-' }}</td>
                        <td>{{ $item->sort_order ?? 0 }}</td>
                        <td>
                            @if($item->isFillable('is_active'))
                            <span class="badge {{ $item->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $item->is_active ? 'Active' : 'Inactive' }}</span>
                            @else
                            <span class="badge bg-secondary">—</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1 align-items-center">
                                {{-- Inline edit --}}
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#edit-{{ $item->id }}" title="Edit"><i class="bi bi-pencil"></i></button>
                                @if($item->isFillable('is_active'))
                                <form method="POST" action="{{ route('admin.master-data.toggle', [$type, $item->id]) }}">
                                    @csrf
                                    <button class="btn btn-sm {{ $item->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}" title="{{ $item->is_active ? 'Deactivate' : 'Activate' }}">
                                        <i class="bi bi-{{ $item->is_active ? 'pause' : 'play' }}-circle"></i>
                                    </button>
                                </form>
                                @endif
                                <form method="POST" action="{{ route('admin.master-data.destroy', [$type, $item->id]) }}" onsubmit="return confirm('Delete \"{{ addslashes($item->name) }}\"? This cannot be undone.')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <tr class="collapse" id="edit-{{ $item->id }}">
                        <td colspan="{{ $colspan }}" class="bg-light">
                            <form method="POST" action="{{ route('admin.master-data.update', [$type, $item->id]) }}" class="row g-2 align-items-end p-2">
                                @csrf @method('PUT')
                                <div class="col-md-4">
                                    <label class="form-label small mb-1">Name</label>
                                    <input name="name" class="form-control form-control-sm" value="{{ $item->name }}" required maxlength="150">
                                </div>
                                @if($hasParent)
                                <div class="col-md-3">
                                    <label class="form-label small mb-1">{{ $parentLabel }}</label>
                                    <select name="parent_id" class="form-select form-select-sm">
                                        <option value="">None</option>
                                        @foreach($meta['parents'] as $parent)
                                        <option value="{{ $parent->id }}" {{ $item->{$parentField} == $parent->id ? 'selected' : '' }}>{{ $parent->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @endif
                                <div class="col-md-2">
                                    <label class="form-label small mb-1">Sort Order</label>
                                    <input type="number" name="sort_order" class="form-control form-control-sm" value="{{ $item->sort_order ?? 0 }}" min="0">
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-sm btn-primary">Save</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#edit-{{ $item->id }}">Cancel</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="{{ $colspan }}" class="text-center text-muted py-5">
                        <i class="bi bi-database d-block fs-2 mb-2"></i>
                        No {{ strtolower($label) }} records yet. Add one above.
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($items->hasPages())
    <div class="card-footer">{{ $items->links() }}</div>
    @endif
</div>
@endsection
