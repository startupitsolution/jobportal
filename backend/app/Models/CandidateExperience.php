<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CandidateExperience extends Model
{
    use HasFactory;

    protected $table = 'candidate_experiences';

    protected $fillable = [
        'candidate_profile_id', 'job_title', 'company_name', 'location', 'employment_type', 'start_date', 'end_date', 'is_current', 'description', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
        ];
    }
}