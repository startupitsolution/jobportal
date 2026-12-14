<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeatureFlag extends Model
{
    use HasFactory;

    protected $table = 'feature_flags';

    protected $fillable = [
        'key', 'name', 'description', 'is_enabled', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
        ];
    }

    public static function enabled(string $key): bool
    {
        return cache()->rememberForever('feature:' . $key, function () use ($key) {
            $flag = static::where('key', $key)->first();
            return $flag ? (bool) $flag->is_enabled : true;
        });
    }

    public static function setEnabled(string $key, bool $enabled): void
    {
        static::where('key', $key)->update(['is_enabled' => $enabled]);
        cache()->forget('feature:' . $key);
    }
}
