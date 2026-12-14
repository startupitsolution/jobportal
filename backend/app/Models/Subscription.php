<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    use HasFactory;

    protected $table = 'subscriptions';

    protected $fillable = [
        'user_id', 'subscription_plan_id', 'payment_id', 'status', 'starts_at', 'ends_at', 'trial_ends_at', 'cancelled_at', 'amount_paid',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'amount_paid' => 'decimal:2',
        ];
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function usages(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SubscriptionUsage::class);
    }

    public function payment(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function scopeActive(\Illuminate\Database\Eloquent\Builder $q): \Illuminate\Database\Eloquent\Builder
    {
        return $q->whereIn('status', ['active', 'trialing'])->where('ends_at', '>', now());
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['active', 'trialing']) && $this->ends_at?->isFuture();
    }

    public function consume(string $featureKey, int $amount = 1): bool
    {
        $limit = $this->plan?->featureLimit($featureKey);
        if ($limit === null) return true; // unlimited
        $usage = $this->usages()->firstOrCreate(['feature_key' => $featureKey]);
        if ($usage->used + $amount > $limit) return false;
        $usage->increment('used', $amount);
        return true;
    }

    public function remaining(string $featureKey): ?int
    {
        $limit = $this->plan?->featureLimit($featureKey);
        if ($limit === null) return null;
        $used = $this->usages()->where('feature_key', $featureKey)->value('used') ?? 0;
        return max(0, $limit - $used);
    }
}
