<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CandidateProfile extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'candidate_profiles';

    protected $fillable = [
        'user_id', 'headline', 'about', 'date_of_birth', 'gender', 'career_objective', 'current_location', 'hometown', 'preferred_locations', 'expected_salary', 'current_salary', 'salary_currency', 'notice_period', 'total_experience_years', 'preferred_work_mode', 'open_to_work', 'portfolio_url', 'linkedin_url', 'github_url', 'profile_visibility', 'show_contact', 'show_resume', 'hide_contact_info', 'hide_current_company', 'searchable', 'profile_completion',
    ];

    protected function casts(): array
    {
        return [
            'preferred_locations' => 'array',
            'expected_salary' => 'decimal:2',
            'current_salary' => 'decimal:2',
            'total_experience_years' => 'decimal:1',
            'open_to_work' => 'boolean',
            'show_contact' => 'boolean',
            'show_resume' => 'boolean',
            'hide_contact_info' => 'boolean',
            'hide_current_company' => 'boolean',
            'date_of_birth' => 'date',
            'searchable' => 'boolean',
        ];
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function experiences(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CandidateExperience::class)->orderBy('sort_order')->orderByDesc('start_date');
    }

    public function educations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CandidateEducation::class)->orderBy('sort_order')->orderByDesc('end_year');
    }

    public function skills(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'candidate_skills')->withPivot(['proficiency', 'years_of_experience'])->withTimestamps();
    }

    public function projects(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CandidateProject::class)->orderBy('sort_order');
    }

    public function certifications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CandidateCertification::class);
    }

    public function languages(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CandidateLanguage::class);
    }

    public function documents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CandidateDocument::class);
    }

    public function preferences(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CandidatePreference::class);
    }

    public function profileViews(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CandidateProfileView::class);
    }

    public function totalExperienceYears(): float
    {
        $months = 0;
        foreach ($this->experiences as $exp) {
            $start = $exp->start_date; $end = $exp->is_current ? now() : $exp->end_date;
            if ($start && $end) { $months += $start->diffInMonths($end); }
        }
        return round($months / 12, 1);
    }

    public function recalculateCompletion(): int
    {
        $score = 0;
        $score += $this->headline ? 10 : 0;
        $score += $this->about ? 10 : 0;
        $score += $this->experiences()->exists() ? 15 : 0;
        $score += $this->educations()->exists() ? 15 : 0;
        $score += $this->skills()->exists() ? 15 : 0;
        $score += $this->user?->avatar ? 10 : 0;
        $score += $this->current_location ? 10 : 0;
        $score += $this->documents()->where('type', 'resume')->exists() ? 15 : 0;
        $this->update(['profile_completion' => min(100, $score)]);
        return $this->profile_completion;
    }
}
