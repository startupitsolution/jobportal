@extends('layouts.dashboard')
@section('title', 'Blogs')
@section('page_title', 'Blogs')
@section('sidebar', 'partials.sidebar-admin')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
<li class="breadcrumb-item active">Blogs</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h6 class="mb-0 fw-bold">Blog Posts</h6>
            <small class="text-muted">Career tips, industry news and guides shown on the website.</small>
        </div>
        <a href="{{ route('admin.cms.blogs.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>New Post
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Cover</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Published</th>
                    <th>Views</th>
                    <th>Updated</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($blogs as $blog)
                @php
                    $cover = $blog->cover_image ?? $blog->featured_image ?? null;
                    $cat = $blog->category;
                    $catName = is_object($cat) ? ($cat->name ?? null) : $cat;
                @endphp
                <tr>
                    <td>
                        @if($cover)
                            <img src="{{ asset('storage/'.$cover) }}" alt="" class="rounded border"
                                 style="width:80px;height:45px;object-fit:cover">
                        @else
                            <div class="rounded border bg-light d-flex align-items-center justify-content-center text-muted"
                                 style="width:80px;height:45px"><i class="bi bi-image"></i></div>
                        @endif
                    </td>
                    <td>
                        <div class="fw-semibold">{{ $blog->title }}</div>
                        <div class="text-muted small">{{ Str::limit($blog->excerpt, 60) }}</div>
                    </td>
                    <td class="small">{{ $catName ?: '—' }}</td>
                    <td>
                        @php
                            $statusBadge = match($blog->status) {
                                'published' => 'bg-success-subtle text-success border',
                                'archived'  => 'bg-warning-subtle text-warning-emphasis border',
                                default     => 'bg-secondary-subtle text-secondary border',
                            };
                        @endphp
                        <span class="badge {{ $statusBadge }} text-capitalize">{{ $blog->status }}</span>
                        @if($blog->is_featured ?? false)<i class="bi bi-star-fill text-warning ms-1" title="Featured"></i>@endif
                    </td>
                    <td class="small text-muted">{{ $blog->published_at?->format('d M Y') ?? '—' }}</td>
                    <td class="small">{{ number_format($blog->views_count ?? 0) }}</td>
                    <td class="small text-muted">{{ $blog->updated_at?->format('d M Y') }}</td>
                    <td class="text-end">
                        <a href="{{ route('admin.cms.blogs.edit', $blog) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="POST" action="{{ route('admin.cms.blogs.destroy', $blog) }}" class="d-inline"
                              onsubmit="return confirm('Delete &quot;{{ addslashes($blog->title) }}&quot;? This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-5">
                        <i class="bi bi-newspaper fs-1 d-block mb-2"></i>
                        No blog posts yet.
                        <a href="{{ route('admin.cms.blogs.create') }}">Write your first post</a>.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($blogs->hasPages())
    <div class="card-footer">{{ $blogs->links() }}</div>
    @endif
</div>
@endsection
