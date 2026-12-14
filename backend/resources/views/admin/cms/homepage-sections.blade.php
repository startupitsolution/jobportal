@extends('layouts.dashboard')
@section('title', 'Homepage Sections')
@section('page_title', 'Homepage Sections')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Homepage Sections</li>
@endsection

@section('content')
@php
    $items = $sections->values();
    $ids = $items->pluck('id')->map(fn($id) => (int) $id)->all();
@endphp

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h6 class="mb-0 fw-bold">Homepage Sections</h6>
            <small class="text-muted">Control which sections appear on the website &amp; mobile app homepages, their order, titles and item limits.</small>
        </div>
        <span class="badge bg-primary-subtle text-primary border">{{ $items->count() }} sections</span>
    </div>
    <div class="list-group list-group-flush">
        @forelse($items as $section)
            @php
                $cfg = $section->config;
                if (is_string($cfg)) { $cfg = json_decode($cfg, true); }
                $cfg = is_array($cfg) ? $cfg : [];
                $limit = $cfg['limit'] ?? 8;
            @endphp
            <div class="list-group-item">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    {{-- Reorder controls --}}
                    <div class="d-flex flex-column text-muted">
                        <button type="button" class="btn btn-sm btn-link p-0 lh-1 js-move"
                                data-ids="{{ json_encode($ids) }}" data-id="{{ $section->id }}" data-dir="up"
                                title="Move up" {{ $loop->first ? 'disabled' : '' }}>
                            <i class="bi bi-chevron-up"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-link p-0 lh-1 js-move"
                                data-ids="{{ json_encode($ids) }}" data-id="{{ $section->id }}" data-dir="down"
                                title="Move down" {{ $loop->last ? 'disabled' : '' }}>
                            <i class="bi bi-chevron-down"></i>
                        </button>
                    </div>

                    <div class="flex-grow-1" style="min-width: 220px">
                        <div class="fw-semibold">
                            {{ $section->title }}
                            <code class="small text-muted">{{ $section->key }}</code>
                        </div>
                        @if($section->subtitle)
                            <div class="text-muted small">{{ $section->subtitle }}</div>
                        @endif
                    </div>

                    <span class="badge bg-light text-dark border text-capitalize" title="Platform">{{ $section->platform }}</span>
                    <span class="badge bg-light text-dark border" title="Items limit">Limit: {{ $limit }}</span>
                    <span class="badge bg-light text-dark border" title="Sort order">#{{ $section->sort_order }}</span>

                    <div class="ms-auto d-flex align-items-center gap-2">
                        <form method="POST" action="{{ route('admin.cms.sections.toggle', $section) }}">
                            @csrf
                            <button type="submit" class="btn btn-sm {{ $section->is_enabled ? 'btn-success' : 'btn-outline-secondary' }}"
                                    title="{{ $section->is_enabled ? 'Click to disable' : 'Click to enable' }}">
                                <i class="bi {{ $section->is_enabled ? 'bi-toggle-on' : 'bi-toggle-off' }}"></i>
                                {{ $section->is_enabled ? 'Enabled' : 'Disabled' }}
                            </button>
                        </form>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                data-bs-target="#sectionModal{{ $section->id }}">
                            <i class="bi bi-pencil"></i> Edit
                        </button>
                    </div>
                </div>
            </div>

            {{-- Edit modal --}}
            <div class="modal fade" id="sectionModal{{ $section->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form method="POST" action="{{ route('admin.cms.sections.update', $section) }}" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Section — <code>{{ $section->key }}</code></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">Title <span class="text-danger">*</span></label>
                                    <input type="text" name="title" class="form-control" required maxlength="150"
                                           value="{{ old('title', $section->title) }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Subtitle</label>
                                    <input type="text" name="subtitle" class="form-control" maxlength="255"
                                           value="{{ old('subtitle', $section->subtitle) }}">
                                </div>
                                <div class="row g-3">
                                    <div class="col-6">
                                        <label class="form-label">Platform <span class="text-danger">*</span></label>
                                        <select name="platform" class="form-select" required>
                                            @foreach(['web' => 'Web', 'app' => 'App', 'both' => 'Web & App'] as $val => $label)
                                                <option value="{{ $val }}" {{ old('platform', $section->platform) === $val ? 'selected' : '' }}>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Item limit</label>
                                        <input type="number" name="limit" class="form-control" min="1" max="50"
                                               value="{{ old('limit', $limit) }}">
                                        <div class="form-text">Max items shown (1–50).</div>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <label class="form-label">Background Image</label>
                                    @if(!empty($cfg['background_image']))
                                        <div class="mb-2">
                                            <img src="{{ asset('storage/' . $cfg['background_image']) }}" alt="Background" class="rounded border" style="max-height:60px;max-width:100%;object-fit:cover">
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="remove_background" value="1" id="rmBg{{ $section->id }}">
                                            <label class="form-check-label small text-danger" for="rmBg{{ $section->id }}">Remove background image</label>
                                        </div>
                                    @endif
                                    <input type="file" name="background_image" class="form-control" accept="image/*">
                                    <div class="form-text">Optional. Shown behind the section on the website (max 4MB).</div>
                                </div>
                                @if($section->key === 'hero')
                                <hr class="my-3">
                                <label class="form-label fw-semibold">Hero Banner Settings</label>

                                <div class="mb-3">
                                    <label class="form-label">Badge Text <span class="text-muted fw-normal">(small pill above heading)</span></label>
                                    <input type="text" name="badge" class="form-control" maxlength="80"
                                           value="{{ old('badge', $cfg['badge'] ?? '') }}" placeholder="Your next career starts here">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Heading <span class="text-muted fw-normal">(leave blank for default)</span></label>
                                    <input type="text" name="heading" class="form-control" maxlength="200"
                                           value="{{ old('heading', $cfg['heading'] ?? '') }}" placeholder="Find Your Dream Job. Build Your Career.">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Subheading</label>
                                    <textarea name="subheading" class="form-control" rows="2" maxlength="500"
                                              placeholder="Discover exciting career opportunities…">{{ old('subheading', $cfg['subheading'] ?? '') }}</textarea>
                                </div>

                                <div class="row g-3">
                                    <div class="col-6">
                                        <label class="form-label">Desktop Image</label>
                                        @if(!empty($cfg['hero_image']))
                                            <div class="mb-2">
                                                <img src="{{ asset('storage/'.$cfg['hero_image']) }}" class="rounded border" style="max-height:70px;max-width:100%;object-fit:cover">
                                            </div>
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox" name="remove_hero_image" value="1" id="rmHero{{ $section->id }}">
                                                <label class="form-check-label small text-danger" for="rmHero{{ $section->id }}">Remove image</label>
                                            </div>
                                        @endif
                                        <input type="file" name="hero_image" class="form-control" accept="image/jpeg,image/png,image/webp">
                                        <div class="form-text">JPG/PNG/WebP, max 4MB. Recommended 1000×800.</div>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Mobile Image</label>
                                        @if(!empty($cfg['mobile_image']))
                                            <div class="mb-2">
                                                <img src="{{ asset('storage/'.$cfg['mobile_image']) }}" class="rounded border" style="max-height:70px;max-width:100%;object-fit:cover">
                                            </div>
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox" name="remove_mobile_image" value="1" id="rmMob{{ $section->id }}">
                                                <label class="form-check-label small text-danger" for="rmMob{{ $section->id }}">Remove image</label>
                                            </div>
                                        @endif
                                        <input type="file" name="mobile_image" class="form-control" accept="image/jpeg,image/png,image/webp">
                                        <div class="form-text">Optional. Falls back to desktop image.</div>
                                    </div>
                                </div>

                                <div class="row g-3 mt-1">
                                    <div class="col-6">
                                        <label class="form-label">Image Alt Text</label>
                                        <input type="text" name="image_alt" class="form-control" maxlength="150"
                                               value="{{ old('image_alt', $cfg['image_alt'] ?? '') }}" placeholder="Professionals collaborating…">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">CTA Text</label>
                                        <input type="text" name="cta_text" class="form-control" maxlength="60"
                                               value="{{ old('cta_text', $cfg['cta_text'] ?? '') }}" placeholder="e.g. Post a Job Free">
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <label class="form-label">CTA Link</label>
                                    <input type="text" name="cta_link" class="form-control" maxlength="500"
                                           value="{{ old('cta_link', $cfg['cta_link'] ?? '') }}" placeholder="/pricing or https://…">
                                </div>

                                <div class="row g-3 mt-1">
                                    <div class="col-6">
                                        <div class="form-check form-switch mt-2">
                                            <input class="form-check-input" type="checkbox" name="show_search" value="1" id="showSearch{{ $section->id }}" {{ ($cfg['show_search'] ?? '1') !== '0' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="showSearch{{ $section->id }}">Show search bar</label>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-check form-switch mt-2">
                                            <input class="form-check-input" type="checkbox" name="show_popular" value="1" id="showPopular{{ $section->id }}" {{ ($cfg['show_popular'] ?? '1') !== '0' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="showPopular{{ $section->id }}">Show popular searches</label>
                                        </div>
                                    </div>
                                </div>
                                @endif

                                @if(in_array($section->key, ['success_stories', 'hero'], true))
                                <hr class="my-3">
                                <label class="form-label fw-semibold">Stat Overrides <span class="text-muted fw-normal">(optional — leave blank for live counts)</span></label>
                                <div class="row g-2">
                                    <div class="col-4">
                                        <input type="text" name="stat_hires" class="form-control form-control-sm" placeholder="Hires" value="{{ old('stat_hires', $cfg['stat_hires'] ?? '') }}">
                                    </div>
                                    <div class="col-4">
                                        <input type="text" name="stat_companies" class="form-control form-control-sm" placeholder="Companies" value="{{ old('stat_companies', $cfg['stat_companies'] ?? '') }}">
                                    </div>
                                    <div class="col-4">
                                        <input type="text" name="stat_candidates" class="form-control form-control-sm" placeholder="Candidates" value="{{ old('stat_candidates', $cfg['stat_candidates'] ?? '') }}">
                                    </div>
                                </div>
                                <div class="form-text">Order: Successful Hires · Companies Hiring · Candidates Placed. Values like "500+" allowed.</div>
                                @endif
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="list-group-item text-center text-muted py-5">
                <i class="bi bi-layout-three-columns fs-1 d-block mb-2"></i>
                No homepage sections found.
            </div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    document.querySelectorAll('.js-move').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var ids = JSON.parse(btn.dataset.ids);
            var i = ids.indexOf(parseInt(btn.dataset.id, 10));
            var j = btn.dataset.dir === 'up' ? i - 1 : i + 1;
            if (i < 0 || j < 0 || j >= ids.length) return;
            var tmp = ids[i]; ids[i] = ids[j]; ids[j] = tmp;
            var order = ids.map(function (id, k) { return { id: id, sort_order: k + 1 }; });
            fetch("{{ route('admin.cms.sections.reorder') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ order: order })
            }).then(function (res) {
                if (res.ok) { window.location.reload(); }
            });
        });
    });
})();
</script>
@endpush
