<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\CareerResource;

class BlogController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $blogs = Blog::published()
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->when($request->q, fn($q) => $q->where(fn($w) => $w
                ->where('title', 'like', "%{$request->q}%")
                ->orWhere('excerpt', 'like', "%{$request->q}%")
                ->orWhere('content', 'like', "%{$request->q}%")))
            ->latest('published_at')->paginate(9)->withQueryString();
        $featured = Blog::published()->where('is_featured', true)
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->latest()->first();
        $categories = Blog::published()->whereNotNull('category')->distinct()->pluck('category');
        return view('website.blogs.index', compact('blogs', 'featured', 'categories'));
    }

    public function show(Blog $blog)
    {
        abort_unless($blog->status === 'published', 404);
        $blog->increment('views_count');
        $related = Blog::published()->where('id', '!=', $blog->id)
            ->where('category', $blog->category)->take(3)->get();
        return view('website.blogs.show', compact('blog', 'related'));
    }

    public function resources()
    {
        $resources = CareerResource::where('is_active', true)->orderBy('sort_order')->get()->groupBy('category');
        return view('website.resources', compact('resources'));
    }

    public function interviewPrep()
    {
        $resources = CareerResource::where('is_active', true)->where('category', 'interview')->orderBy('sort_order')->get();
        $blogs = Blog::published()->where('category', 'interview')->latest()->take(6)->get();
        return view('website.interview-prep', compact('resources', 'blogs'));
    }

    public function salaryGuide()
    {
        $resources = CareerResource::where('is_active', true)->where('category', 'salary')->orderBy('sort_order')->get();
        return view('website.salary-guide', compact('resources'));
    }
}
