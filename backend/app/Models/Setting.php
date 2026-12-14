<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $table = 'settings';

    protected $fillable = [
        'key', 'value', 'type', 'group', 'is_public',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
        ];
    }

    public static function get(string $key, $default = null)
    {
        return cache()->rememberForever('setting:' . $key, function () use ($key, $default) {
            $row = static::where('key', $key)->first();
            return $row ? static::castValue($row) : $default;
        });
    }

    public static function set(string $key, $value, string $type = 'string', string $group = 'general', bool $isPublic = false): void
    {
        $setting = static::firstOrNew(['key' => $key]);
        $setting->value = is_array($value) ? json_encode($value) : $value;
        if (! $setting->exists) {
            $setting->type = $type;
            $setting->group = $group;
            $setting->is_public = $isPublic;
        }
        $setting->save();
        cache()->forget('setting:' . $key);
    }

    public static function flushCache(): void
    {
        static::query()->pluck('key')->each(
            fn ($key) => cache()->forget('setting:' . $key)
        );
    }

    protected static function castValue(Setting $row)
    {
        return match ($row->type) {
            'boolean' => filter_var($row->value, FILTER_VALIDATE_BOOLEAN),
            'integer', 'int' => (int) $row->value,
            'float', 'decimal' => (float) $row->value,
            'json', 'array' => json_decode($row->value, true),
            default => $row->value,
        };
    }
}
