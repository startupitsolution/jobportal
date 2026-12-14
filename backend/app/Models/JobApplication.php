<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobApplication extends Model
{
    use HasFactory;

    protected $table = 'job_applications';

    protected $fillable = [
        'job_id', 'candidate_id', 'resume_id', 'cover_letter', 'expected_salary', 'status', 'applied_at', 'reviewed_at', 'withdrawn_at',
    ];

    protected function casts(): array
    {
        return [
            'expected_salary' => 'decimal:2',
            'applied_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function job(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function candidate(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'candidate_id');
    }

    public function resume(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    public function answers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ApplicationAnswer::class);
    }

    public function statusHistories(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class)->latest();
    }

    public function notes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ApplicationNote::class);
    }

    public function interviews(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Interview::class);
    }

    public function offer(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(JobOffer::class)->latest();
    }

    public function offers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(JobOffer::class);
    }

    public function changeStatus(string $to, ?int $changedBy = null, ?string $remarks = null, ?string $candidateMessage = null): void
    {
        $from = $this->status;
        $this->update(['status' => $to, 'reviewed_at' => now()]);
        $this->statusHistories()->create([
            'from_status' => $from,
            'to_status' => $to,
            'changed_by' => $changedBy,
            'remarks' => $remarks,
            'candidate_message' => $candidateMessage,
        ]);
    }
}
