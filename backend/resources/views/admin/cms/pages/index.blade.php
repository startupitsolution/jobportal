@extends('layouts.dashboard')
@section('title', 'Pages')
@section('page_title', 'CMS Pages')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Pages</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h6 class="mb-0 fw-bold">Pages</h6>
            <small class="text-muted">Static content pages like About Us, Terms, Privacy Policy.</small>
        </div>
        <a href="{{ route('admin.cms.pages.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>New Page
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Title</th>
                    <th>Slug</th>
                    <th>SEO Title</th>
                    <th>Footer</th>
                    <th>Status</th>
                    <th>Updated</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pages as $page)
                <tr>
                    <td class="fw-semibold">{{ $page->title }}</td>
                    <td><code class="small">{{ $page->slug }}</code></td>
                    <td class="small text-muted">{{ Str::limit($page->meta_title, 40) ?: '—' }}</td>
                    <td>
                        @if($page->show_in_footer)
                            <span class="badge bg-light text-dark border"><i class="bi bi-box-arrow-up-right me-1"></i>Footer</span>
                        @else
                            <span class="text-muted small">—</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $page->is_active ? 'bg-success-subtle text-success border' : 'bg-secondary-subtle text-secondary border' }}">
                            {{ $page->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="small text-muted">{{ $page->updated_at?->format('d M Y, h:i A') }}</td>
                    <td class="text-end">
                        <a href="{{ route('admin.cms.pages.edit', $page) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="POST" action="{{ route('admin.cms.pages.destroy', $page) }}" class="d-inline"
                              onsubmit="return confirm('Delete page &quot;{{ addslashes($page->title) }}&quot;? This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-5">
                        <i class="bi bi-file-earmark-text fs-1 d-block mb-2"></i>
                        No pages yet.
                        <a href="{{ route('admin.cms.pages.create') }}">Create your first page</a>.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($pages->hasPages())
    <div class="card-footer">{{ $pages->links() }}</div>
    @endif
</div>
@endsection
