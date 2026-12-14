<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CandidateProfile;
use App\Models\Skill;
use Illuminate\Http\Request;

class CandidateDirectoryController extends Controller
{
    public function index(Request $request)
    {
        $profiles = CandidateProfile::query()
            ->whereIn('profile_visibility', ['public', 'registered'])
            ->with(['user:id,name,avatar', 'skills'])
            ->whereHas('user', fn ($q) => $q->where('status', 'active'))
            ->when($request->filled('q'), fn ($q) => $q->where(function ($qb) use ($request) {
                $qb->where('headline', 'like', '%' . $request->q . '%')
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%' . $request->q . '%'));
            }))
            ->when($request->filled('skills'), fn ($q) => $q->whereHas('skills', fn ($s) => $s->whereIn('skills.id', (array) $request->skills)))
            ->when($request->filled('location'), fn ($q) => $q->where('current_location', 'like', '%' . $request->location . '%'))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $skills = Skill::orderBy('name')->limit(100)->get();

        return view('website.candidates.index', compact('profiles', 'skills'));
    }
}
