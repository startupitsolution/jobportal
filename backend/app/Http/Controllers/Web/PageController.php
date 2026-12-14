<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Page;
use App\Models\SupportCategory;

class PageController extends Controller
{
    public function show(Page $page)
    {
        abort_unless($page->is_active, 404);
        $page->increment('views_count');
        return view('website.page', compact('page'));
    }

    public function help()
    {
        $categories = SupportCategory::where('is_active', true)->get();
        $faqs = Faq::where('is_active', true)->orderBy('sort_order')->get()->groupBy('category');
        return view('website.help', compact('categories', 'faqs'));
    }

    public function faqs()
    {
        $faqs = Faq::where('is_active', true)->orderBy('sort_order')->get()->groupBy('category');
        return view('website.faqs', compact('faqs'));
    }
}
