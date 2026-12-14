<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobScreeningQuestion extends Model
{
    use HasFactory;

    protected $table = 'job_screening_questions';

    protected $fillable = [
        'job_id', 'question', 'type', 'options', 'is_required', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
        ];
    }

    public function job(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Job::class);
    }
}
