<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ResumeTemplate;

class ResumeBuilderController extends Controller
{
    public function landing()
    {
        $templates = ResumeTemplate::where('is_active', true)->orderBy('sort_order')->take(6)->get();
        $templateCount = ResumeTemplate::where('is_active', true)->count();

        return view('website.resume-builder', compact('templates', 'templateCount'));
    }
}
