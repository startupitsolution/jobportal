<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppNavigationItem extends Model
{
    use HasFactory;

    protected $table = 'app_navigation_items';

    protected $fillable = [
        'role', 'key', 'label', 'icon', 'route', 'is_enabled', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
        ];
    }
}