<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TalentPoolCandidate extends Model
{
    use HasFactory;

    protected $table = 'talent_pool_candidates';

    protected $fillable = [
        'talent_pool_id', 'candidate_id',
    ];

    public function pool(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(TalentPool::class, 'talent_pool_id');
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'candidate_id');
    }
}