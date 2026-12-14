<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CandidatePreference extends Model
{
    use HasFactory;

    protected $table = 'candidate_preferences';

    protected $fillable = [
        'candidate_profile_id', 'job_types', 'work_modes', 'preferred_categories', 'preferred_industries', 'email_job_alerts', 'push_notifications', 'alert_frequency',
    ];

    protected function casts(): array
    {
        return [
            'job_types' => 'array',
            'work_modes' => 'array',
            'preferred_categories' => 'array',
            'preferred_industries' => 'array',
            'email_job_alerts' => 'boolean',
            'push_notifications' => 'boolean',
        ];
    }
}