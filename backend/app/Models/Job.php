<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Job extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'jobs';

    protected $fillable = [
        'company_id', 'posted_by', 'title', 'slug', 'description', 'responsibilities', 'eligibility_criteria', 'benefits', 'job_category_id', 'job_subcategory_id', 'industry_id', 'job_type_id', 'work_mode_id', 'qualification_id', 'experience_level_id', 'department_id', 'designation_id', 'country_id', 'state_id', 'city_id', 'location_text', 'salary_min', 'salary_max', 'salary_currency', 'salary_period', 'salary_visible', 'vacancies', 'application_deadline', 'status', 'is_featured', 'featured_until', 'is_remote', 'is_fresher_friendly', 'is_internship', 'rejection_reason', 'approved_by', 'approved_at', 'published_at', 'views_count', 'applications_count',
    ];

    protected function casts(): array
    {
        return [
            'salary_min' => 'decimal:2',
            'salary_max' => 'decimal:2',
            'salary_visible' => 'boolean',
            'application_deadline' => 'date',
            'is_featured' => 'boolean',
            'featured_until' => 'datetime',
            'is_remote' => 'boolean',
            'is_fresher_friendly' => 'boolean',
            'is_internship' => 'boolean',
            'benefits' => 'array',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Job $job) {
            if (blank($job->slug)) {
                $job->slug = \Illuminate\Support\Str::slug($job->title) . '-' . \Illuminate\Support\Str::random(6);
            }
        });
    }

    public function company(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function postedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(JobCategory::class, 'job_category_id');
    }

    public function subcategory(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(JobSubcategory::class, 'job_subcategory_id');
    }

    public function industry(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function jobType(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(JobType::class);
    }

    public function workMode(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(WorkMode::class);
    }

    public function qualification(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Qualification::class);
    }

    public function experienceLevel(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ExperienceLevel::class);
    }

    public function city(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function state(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function country(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function skills(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'job_skills')->withPivot('is_required')->withTimestamps();
    }

    public function screeningQuestions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(JobScreeningQuestion::class)->orderBy('sort_order');
    }

    public function applications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function savedByUsers(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_jobs')->withTimestamps();
    }

    public function views(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(JobView::class);
    }

    public function scopeActive(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('status', 'active');
    }

    public function scopePublished(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('application_deadline')->orWhere('application_deadline', '>=', now()->toDateString()));
    }

    public function getIsOpenAttribute(): bool
    {
        return $this->status === 'active'
            && (is_null($this->application_deadline) || $this->application_deadline >= now()->toDateString());
    }

    public function getLocationAttribute(): string
    {
        return $this->location_text ?: collect([$this->city?->name, $this->state?->name])->filter()->implode(', ') ?: 'Not specified';
    }

    public function getFormattedSalaryAttribute(): ?string
    {
        if (!$this->salary_visible) return null;
        return \App\Support\Salary::format(
            $this->salary_min,
            $this->salary_max,
            $this->salary_currency ?: 'INR',
            $this->salary_period ?: 'yearly'
        );
    }
}
