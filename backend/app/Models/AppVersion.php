<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppVersion extends Model
{
    use HasFactory;

    protected $table = 'app_versions';

    protected $fillable = [
        'platform', 'version', 'build_number', 'min_supported_version', 'force_update', 'release_notes', 'store_url', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'force_update' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}