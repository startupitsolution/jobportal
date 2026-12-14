<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationPreference extends Model
{
    use HasFactory;

    protected $table = 'notification_preferences';

    protected $fillable = [
        'user_id', 'email_enabled', 'push_enabled', 'sms_enabled', 'event_preferences',
    ];

    protected function casts(): array
    {
        return [
            'event_preferences' => 'array',
            'email_enabled' => 'boolean',
            'push_enabled' => 'boolean',
            'sms_enabled' => 'boolean',
        ];
    }
}