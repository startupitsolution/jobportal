<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobAlert extends Model
{
    use HasFactory;

    protected $table = 'job_alerts';

    protected $fillable = [
        'user_id', 'name', 'criteria', 'frequency', 'is_active', 'last_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'criteria' => 'array',
            'is_active' => 'boolean',
            'last_sent_at' => 'datetime',
        ];
    }
}