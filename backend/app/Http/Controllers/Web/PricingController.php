<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;

class PricingController extends Controller
{
    public function index(Request $request)
    {
        $target = in_array($request->query('audience'), ['employer']) ? 'employer' : 'candidate';

        $plans = SubscriptionPlan::where('is_active', true)
            ->where('target', $target)
            ->with('features')
            ->orderBy('sort_order')
            ->orderBy('price')
            ->get();

        return view('website.pricing', compact('plans', 'target'));
    }
}
