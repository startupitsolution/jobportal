<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'companies';

    protected $fillable = [
        'name', 'slug', 'logo', 'cover_image', 'industry_id', 'company_size', 'established_year', 'website', 'email', 'phone', 'headquarters', 'description', 'culture', 'benefits', 'social_links', 'verification_status', 'verified_at', 'verified_by', 'rejection_reason', 'status', 'is_featured', 'followers_count', 'rating', 'reviews_count',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'is_featured' => 'boolean',
            'rating' => 'decimal:2',
            'benefits' => 'array',
            'social_links' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Company $company) {
            if (blank($company->slug)) {
                $company->slug = \Illuminate\Support\Str::slug($company->name) . '-' . \Illuminate\Support\Str::random(5);
            }
        });
    }

    public function industry(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function members(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CompanyMember::class);
    }

    public function jobs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Job::class);
    }

    public function activeJobs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Job::class)->where('status', 'active');
    }

    public function reviews(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CompanyReview::class);
    }

    public function followers(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_followers')->withTimestamps();
    }

    public function locations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CompanyLocation::class);
    }

    public function galleries(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CompanyGallery::class)->orderBy('sort_order');
    }

    public function gallery(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->galleries();
    }

    public function documents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CompanyDocument::class);
    }

    public function verification(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CompanyVerification::class)->latest();
    }

    public function owner(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(EmployerProfile::class)->where('is_owner', true);
    }

    public function savedCandidates(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_candidates', 'company_id', 'candidate_id')
            ->withPivot('saved_by')->withTimestamps();
    }

    public function talentPools(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TalentPool::class);
    }

    public function incrementFollowersMetric(): void
    {
        $this->update([
            'followers_count' => $this->followers()->count(),
            'reviews_count' => $this->reviews()->where('status', 'approved')->count(),
            'rating' => $this->reviews()->where('status', 'approved')->avg('rating') ?? 0,
        ]);
    }
}
