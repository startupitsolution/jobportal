<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentSubmission extends Model
{
    use HasFactory;

    protected $table = 'assessment_submissions';

    protected $fillable = [
        'assessment_id', 'candidate_id', 'submission_text', 'attachment', 'score', 'evaluator_notes', 'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'submitted_at' => 'datetime',
        ];
    }
}