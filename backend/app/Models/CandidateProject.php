<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CandidateProject extends Model
{
    use HasFactory;

    protected $table = 'candidate_projects';

    protected $fillable = [
        'candidate_profile_id', 'title', 'description', 'project_url', 'technologies', 'start_date', 'end_date', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }
}