<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SubscriptionPlanController extends Controller
{
    public function index()
    {
        $plans = SubscriptionPlan::with('features')
            ->withCount([
                'subscriptions',
                'subscriptions as active_subscriptions_count' => fn ($q) => $q
                    ->whereIn('status', ['active', 'trialing'])
                    ->where(fn ($qq) => $qq->whereNull('ends_at')->orWhere('ends_at', '>', now())),
            ])
            ->orderBy('sort_order')->orderBy('price')->get();

        return view('admin.plans.index', compact('plans'));
    }

    public function create()
    {
        return view('admin.plans.form', [
            'plan' => new SubscriptionPlan(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedPlan($request);
        $data['slug'] = $data['slug'] ?? Str::slug($data['name']) . '-' . Str::lower(Str::random(6));
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');

        $plan = SubscriptionPlan::create($data);
        $this->syncFeatures($plan, $request->input('features'));

        return redirect()->route('admin.plans.index')->with('success', 'Plan created.');
    }

    public function edit(SubscriptionPlan $plan)
    {
        $plan->load('features');
        return view('admin.plans.form', compact('plan'));
    }

    public function update(Request $request, SubscriptionPlan $plan)
    {
        $data = $this->validatedPlan($request, $plan);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');

        $plan->update($data);
        $this->syncFeatures($plan, $request->input('features'));

        return redirect()->route('admin.plans.index')->with('success', 'Plan updated.');
    }

    public function toggle(SubscriptionPlan $plan)
    {
        $plan->update(['is_active' => !$plan->is_active]);
        return back()->with('success', 'Plan ' . ($plan->is_active ? 'activated' : 'deactivated') . '.');
    }

    public function destroy(SubscriptionPlan $plan)
    {
        if ($plan->subscriptions()->exists()) {
            return back()->with('error', 'Cannot delete a plan that has subscriptions. Deactivate it instead.');
        }

        $plan->delete();
        return redirect()->route('admin.plans.index')->with('success', 'Plan deleted.');
    }

    public function subscriptions(Request $request)
    {
        $subscriptions = Subscription::with(['user', 'plan', 'payment'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('plan'), fn ($q) => $q->where('subscription_plan_id', $request->plan))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('user', fn ($u) => $u
                ->where('name', 'like', '%' . $request->q . '%')
                ->orWhere('email', 'like', '%' . $request->q . '%')))
            ->latest()->paginate(15)->withQueryString();

        $plans = SubscriptionPlan::orderBy('name')->get();
        $counts = Subscription::selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');

        return view('admin.subscriptions.index', compact('subscriptions', 'plans', 'counts'));
    }

    public function coupons(Request $request)
    {
        $coupons = Coupon::withCount('usages')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($qb) => $qb
                ->where('code', 'like', '%' . $request->q . '%')
                ->orWhere('description', 'like', '%' . $request->q . '%')))
            ->when($request->filled('applies_to'), fn ($q) => $q->where('applies_to', $request->applies_to))
            ->when(in_array($request->status, ['active', 'inactive']), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.coupons.index', compact('coupons'));
    }

    public function storeCoupon(Request $request)
    {
        $data = $this->validatedCoupon($request);
        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = $request->boolean('is_active', true);

        Coupon::create($data);
        return redirect()->route('admin.coupons.index')->with('success', 'Coupon created.');
    }

    public function updateCoupon(Request $request, Coupon $coupon)
    {
        $data = $this->validatedCoupon($request, $coupon);
        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = $request->boolean('is_active');

        $coupon->update($data);
        return redirect()->route('admin.coupons.index')->with('success', 'Coupon updated.');
    }

    public function toggleCoupon(Coupon $coupon)
    {
        $coupon->update(['is_active' => !$coupon->is_active]);
        return back()->with('success', 'Coupon ' . ($coupon->is_active ? 'activated' : 'deactivated') . '.');
    }

    public function destroyCoupon(Coupon $coupon)
    {
        if ($coupon->usages()->exists() || $coupon->used_count > 0) {
            return back()->with('error', 'Cannot delete a coupon that has been used. Deactivate it instead.');
        }

        $coupon->delete();
        return redirect()->route('admin.coupons.index')->with('success', 'Coupon deleted.');
    }

    private function validatedPlan(Request $request, ?SubscriptionPlan $plan = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:150',
            'slug' => ['nullable', 'string', 'max:150', 'alpha_dash', Rule::unique('subscription_plans', 'slug')->ignore($plan?->id)],
            'target' => ['required', Rule::in(['candidate', 'employer'])],
            'description' => 'nullable|string|max:8000',
            'price' => 'required|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'duration_unit' => ['required', Rule::in(['day', 'month', 'quarter', 'year'])],
            'duration_value' => 'required|integer|min:1|max:120',
            'trial_days' => 'nullable|integer|min:0|max:365',
            'sort_order' => 'nullable|integer|min:0',
            'features' => 'nullable|array',
            'features.*.key' => 'nullable|string|max:100',
            'features.*.label' => 'nullable|string|max:150',
            'features.*.value' => 'nullable|string|max:150',
            'features.*.limit_value' => 'nullable|integer|min:0',
        ]);
    }

    private function validatedCoupon(Request $request, ?Coupon $coupon = null): array
    {
        $valueRule = $request->input('type') === 'percentage'
            ? 'required|numeric|min:0|max:100'
            : 'required|numeric|min:0';

        return $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'description' => 'nullable|string|max:1000',
            'type' => ['required', Rule::in(['percentage', 'fixed'])],
            'value' => $valueRule,
            'max_discount' => 'nullable|numeric|min:0',
            'min_order' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'applies_to' => ['required', Rule::in(['all', 'candidate', 'employer'])],
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:starts_at',
        ]);
    }

    /**
     * Replace a plan's feature rows. Accepts `features` keyed by feature_key
     * or as a list of rows containing an explicit `key`.
     */
    private function syncFeatures(SubscriptionPlan $plan, ?array $features): void
    {
        $plan->features()->delete();

        foreach ($features ?? [] as $key => $feature) {
            if (!is_array($feature)) continue;

            $featureKey = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) ($feature['key'] ?? $key));
            if ($featureKey === '') continue;

            $plan->features()->create([
                'feature_key' => $featureKey,
                'label' => $feature['label'] ?? $featureKey,
                'value' => $feature['value'] ?? null,
                'limit_value' => isset($feature['limit_value']) && $feature['limit_value'] !== ''
                    ? (int) $feature['limit_value']
                    : null,
            ]);
        }
    }
}
