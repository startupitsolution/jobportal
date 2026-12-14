<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionUsage extends Model
{
    use HasFactory;

    protected $table = 'subscription_usages';

    protected $fillable = [
        'subscription_id', 'feature_key', 'used',
    ];
}