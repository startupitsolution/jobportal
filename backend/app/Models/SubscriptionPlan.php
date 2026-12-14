<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $table = 'subscription_plans';

    protected $fillable = [
        'name', 'slug', 'target', 'description', 'price', 'currency', 'duration_unit', 'duration_value', 'trial_days', 'is_active', 'is_featured', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function features(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }

    public function subscriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function featureValue(string $key, $default = null)
    {
        return $this->features->firstWhere('feature_key', $key)?->value ?? $default;
    }

    public function featureLimit(string $key): ?int
    {
        return $this->features->firstWhere('feature_key', $key)?->limit_value;
    }
}
