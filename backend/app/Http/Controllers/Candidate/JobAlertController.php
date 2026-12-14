<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Models\JobAlert;
use Illuminate\Http\Request;

class JobAlertController extends Controller
{
    public function index()
    {
        $alerts = auth()->user()->jobAlerts()->latest()->get();
        return view('candidate.job-alerts', compact('alerts'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'keywords' => 'nullable|string|max:255',
            'job_category_id' => 'nullable|exists:job_categories,id',
            'location' => 'nullable|string|max:150',
            'frequency' => 'required|in:daily,weekly,instant',
            'job_type_id' => 'nullable|exists:job_types,id',
            'min_salary' => 'nullable|numeric|min:0',
        ]);

        auth()->user()->jobAlerts()->create([
            'name' => $data['name'],
            'frequency' => $data['frequency'],
            'is_active' => true,
            'criteria' => array_filter([
                'keywords' => $data['keywords'] ?? null,
                'job_category_id' => $data['job_category_id'] ?? null,
                'job_type_id' => $data['job_type_id'] ?? null,
                'location' => $data['location'] ?? null,
                'min_salary' => $data['min_salary'] ?? null,
            ], fn ($v) => $v !== null && $v !== ''),
        ]);

        return back()->with('success', 'Job alert created.');
    }

    public function toggle(JobAlert $alert)
    {
        abort_unless($alert->user_id === auth()->id(), 403);
        $alert->update(['is_active' => !$alert->is_active]);
        return back()->with('success', 'Alert ' . ($alert->is_active ? 'enabled' : 'disabled') . '.');
    }

    public function destroy(JobAlert $alert)
    {
        abort_unless($alert->user_id === auth()->id(), 403);
        $alert->delete();
        return back()->with('success', 'Alert deleted.');
    }
}
