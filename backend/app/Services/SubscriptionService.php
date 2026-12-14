<?php

namespace App\Services;

use App\Models\PlanFeature;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionUsage;
use App\Models\User;
use Carbon\Carbon;

class SubscriptionService
{
    /**
     * Active subscription for a user (most recent non-expired).
     */
    public function activeSubscription(User|int $user): ?Subscription
    {
        $userId = $user instanceof User ? $user->id : $user;

        return Subscription::where('user_id', $userId)
            ->whereIn('status', ['active', 'trialing'])
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->latest('ends_at')
            ->first();
    }

    /**
     * Does the user's active plan grant this feature key?
     */
    public function hasFeature(User|int $user, string $featureKey): bool
    {
        $subscription = $this->activeSubscription($user);
        if (!$subscription) {
            // Free-tier defaults baked into plans with price=0
            $subscription = $this->freeSubscription($user);
            if (!$subscription) return false;
        }
        return $subscription->plan?->features->contains('feature_key', $featureKey) ?? false;
    }

    /**
     * Remaining usage allowance for a feature key (null = unlimited).
     */
    public function remaining(User|int $user, string $featureKey): ?int
    {
        $subscription = $this->activeSubscription($user) ?? $this->freeSubscription($user);
        if (!$subscription || !$subscription->plan) return 0;

        $limit = $subscription->plan->features()
            ->where('feature_key', $featureKey)
            ->value('limit_value');

        if ($limit === null) return null; // unlimited

        $used = SubscriptionUsage::where('subscription_id', $subscription->id)
            ->where('feature_key', $featureKey)
            ->value('used') ?? 0;

        return max(0, (int) $limit - (int) $used);
    }

    /**
     * Record usage against a feature.
     */
    public function recordUsage(User|int $user, string $featureKey, int $amount = 1): void
    {
        $subscription = $this->activeSubscription($user);
        if (!$subscription) return;

        SubscriptionUsage::updateOrCreate(
            ['subscription_id' => $subscription->id, 'feature_key' => $featureKey],
            ['used' => \DB::raw('used + ' . (int) $amount)]
        );
    }

    /**
     * Activate a subscription after successful payment.
     */
    public function activate(User $user, SubscriptionPlan $plan): Subscription
    {
        // Expire any current subscription
        Subscription::where('user_id', $user->id)
            ->where('status', 'active')
            ->update(['status' => 'expired']);

        $endsAt = match ($plan->duration_unit) {
            'day' => now()->addDays($plan->duration_value),
            'week' => now()->addWeeks($plan->duration_value),
            'year' => now()->addYears($plan->duration_value),
            default => now()->addMonths($plan->duration_value),
        };

        return Subscription::create([
            'user_id' => $user->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => $endsAt,
        ]);
    }

    public function cancel(Subscription $subscription): void
    {
        $subscription->update(['status' => 'cancelled', 'cancelled_at' => now()]);
    }

    /**
     * Fallback "free" subscription — maps to the plan with price=0 for the user's type.
     */
    private function freeSubscription(User|int $user): ?Subscription
    {
        $user = $user instanceof User ? $user : User::find($user);
        if (!$user) return null;

        $plan = SubscriptionPlan::where('target', $user->user_type)
            ->where('is_active', true)
            ->where('price', 0)
            ->first();

        if (!$plan) return null;

        // Return a non-persisted object so callers can read ->plan->features()
        $sub = new Subscription(['user_id' => $user->id, 'subscription_plan_id' => $plan->id, 'status' => 'active']);
        $sub->setRelation('plan', $plan);
        return $sub;
    }
}
