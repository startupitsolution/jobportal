<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CareerResource extends Model
{
    use HasFactory;

    protected $table = 'career_resources';

    protected $fillable = [
        'title', 'slug', 'type', 'category', 'excerpt', 'content', 'featured_image', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}