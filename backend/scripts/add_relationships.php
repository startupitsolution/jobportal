<?php
// Injects relationship methods into generated model files (before final closing brace).

$relations = [
    'Role' => "
    public function users(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsToMany
    {
        return \$this->belongsToMany(User::class, 'role_user');
    }

    public function permissions(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsToMany
    {
        return \$this->belongsToMany(Permission::class, 'permission_role');
    }

    public function givePermission(\\App\\Models\\Permission|string \$permission): void
    {
        \$permission = \$permission instanceof Permission ? \$permission : Permission::where('name', \$permission)->firstOrFail();
        \$this->permissions()->syncWithoutDetaching([\$permission->id]);
    }
",
    'Permission' => "
    public function roles(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsToMany
    {
        return \$this->belongsToMany(Role::class, 'permission_role');
    }
",
    'CandidateProfile' => "
    public function user(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class);
    }

    public function experiences(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(CandidateExperience::class)->orderBy('sort_order')->orderByDesc('start_date');
    }

    public function educations(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(CandidateEducation::class)->orderBy('sort_order')->orderByDesc('end_year');
    }

    public function skills(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsToMany
    {
        return \$this->belongsToMany(Skill::class, 'candidate_skills')->withPivot(['proficiency', 'years_of_experience'])->withTimestamps();
    }

    public function projects(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(CandidateProject::class)->orderBy('sort_order');
    }

    public function certifications(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(CandidateCertification::class);
    }

    public function languages(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(CandidateLanguage::class);
    }

    public function documents(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(CandidateDocument::class);
    }

    public function preferences(): \\Illuminate\\Database\\Eloquent\\Relations\\HasOne
    {
        return \$this->hasOne(CandidatePreference::class);
    }

    public function profileViews(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(CandidateProfileView::class);
    }

    public function totalExperienceYears(): float
    {
        \$months = 0;
        foreach (\$this->experiences as \$exp) {
            \$start = \$exp->start_date; \$end = \$exp->is_current ? now() : \$exp->end_date;
            if (\$start && \$end) { \$months += \$start->diffInMonths(\$end); }
        }
        return round(\$months / 12, 1);
    }

    public function recalculateCompletion(): int
    {
        \$score = 0;
        \$score += \$this->headline ? 10 : 0;
        \$score += \$this->about ? 10 : 0;
        \$score += \$this->experiences()->exists() ? 15 : 0;
        \$score += \$this->educations()->exists() ? 15 : 0;
        \$score += \$this->skills()->exists() ? 15 : 0;
        \$score += \$this->user?->avatar ? 10 : 0;
        \$score += \$this->current_location ? 10 : 0;
        \$score += \$this->documents()->where('type', 'resume')->exists() ? 15 : 0;
        \$this->update(['profile_completion' => min(100, \$score)]);
        return \$this->profile_completion;
    }
",
    'Company' => "
    protected static function booted(): void
    {
        static::saving(function (Company \$company) {
            if (blank(\$company->slug)) {
                \$company->slug = \\Illuminate\\Support\\Str::slug(\$company->name) . '-' . \\Illuminate\\Support\\Str::random(5);
            }
        });
    }

    public function industry(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(Industry::class);
    }

    public function members(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(CompanyMember::class);
    }

    public function jobs(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(Job::class);
    }

    public function activeJobs(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(Job::class)->where('status', 'active');
    }

    public function reviews(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(CompanyReview::class);
    }

    public function followers(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsToMany
    {
        return \$this->belongsToMany(User::class, 'company_followers')->withTimestamps();
    }

    public function locations(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(CompanyLocation::class);
    }

    public function galleries(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(CompanyGallery::class)->orderBy('sort_order');
    }

    public function documents(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(CompanyDocument::class);
    }

    public function verification(): \\Illuminate\\Database\\Eloquent\\Relations\\HasOne
    {
        return \$this->hasOne(CompanyVerification::class)->latest();
    }
",
    'EmployerProfile' => "
    public function user(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class);
    }

    public function company(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(Company::class);
    }
",
    'Job' => "
    protected static function booted(): void
    {
        static::saving(function (Job \$job) {
            if (blank(\$job->slug)) {
                \$job->slug = \\Illuminate\\Support\\Str::slug(\$job->title) . '-' . \\Illuminate\\Support\\Str::random(6);
            }
        });
    }

    public function company(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(Company::class);
    }

    public function postedBy(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class, 'posted_by');
    }

    public function category(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(JobCategory::class, 'job_category_id');
    }

    public function subcategory(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(JobSubcategory::class, 'job_subcategory_id');
    }

    public function industry(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(Industry::class);
    }

    public function jobType(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(JobType::class);
    }

    public function workMode(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(WorkMode::class);
    }

    public function qualification(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(Qualification::class);
    }

    public function experienceLevel(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(ExperienceLevel::class);
    }

    public function city(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(City::class);
    }

    public function state(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(State::class);
    }

    public function country(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(Country::class);
    }

    public function skills(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsToMany
    {
        return \$this->belongsToMany(Skill::class, 'job_skills')->withPivot('is_required')->withTimestamps();
    }

    public function screeningQuestions(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(JobScreeningQuestion::class)->orderBy('sort_order');
    }

    public function applications(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(JobApplication::class);
    }

    public function savedByUsers(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsToMany
    {
        return \$this->belongsToMany(User::class, 'saved_jobs')->withTimestamps();
    }

    public function views(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(JobView::class);
    }

    public function scopeActive(\\Illuminate\\Database\\Eloquent\\Builder \$query): \\Illuminate\\Database\\Eloquent\\Builder
    {
        return \$query->where('status', 'active');
    }

    public function scopePublished(\\Illuminate\\Database\\Eloquent\\Builder \$query): \\Illuminate\\Database\\Eloquent\\Builder
    {
        return \$query->where('status', 'active')
            ->where(fn (\$q) => \$q->whereNull('application_deadline')->orWhere('application_deadline', '>=', now()->toDateString()));
    }

    public function getIsOpenAttribute(): bool
    {
        return \$this->status === 'active'
            && (is_null(\$this->application_deadline) || \$this->application_deadline >= now()->toDateString());
    }

    public function getLocationAttribute(): string
    {
        return \$this->location_text ?: collect([\$this->city?->name, \$this->state?->name])->filter()->implode(', ') ?: 'Not specified';
    }

    public function getFormattedSalaryAttribute(): ?string
    {
        if (!\$this->salary_visible || (!\$this->salary_min && !\$this->salary_max)) return null;
        \$fmt = fn (\$v) => number_format((float) \$v);
        \$range = \$this->salary_min && \$this->salary_max
            ? \$fmt(\$this->salary_min) . ' - ' . \$fmt(\$this->salary_max)
            : \$fmt(\$this->salary_min ?: \$this->salary_max);
        return \$this->salary_currency . ' ' . \$range . ' / ' . rtrim(\$this->salary_period, 'ly') . (\$this->salary_period === 'yearly' ? 'yr' : (\$this->salary_period === 'monthly' ? 'mo' : 'hr'));
    }
",
    'JobApplication' => "
    public function job(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(Job::class);
    }

    public function candidate(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class, 'candidate_id');
    }

    public function resume(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(Resume::class);
    }

    public function answers(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(ApplicationAnswer::class);
    }

    public function statusHistories(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(ApplicationStatusHistory::class)->latest();
    }

    public function notes(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(ApplicationNote::class);
    }

    public function interviews(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(Interview::class);
    }

    public function offer(): \\Illuminate\\Database\\Eloquent\\Relations\\HasOne
    {
        return \$this->hasOne(JobOffer::class)->latest();
    }

    public function changeStatus(string \$to, ?int \$changedBy = null, ?string \$remarks = null, ?string \$candidateMessage = null): void
    {
        \$from = \$this->status;
        \$this->update(['status' => \$to, 'reviewed_at' => now()]);
        \$this->statusHistories()->create([
            'from_status' => \$from,
            'to_status' => \$to,
            'changed_by' => \$changedBy,
            'remarks' => \$remarks,
            'candidate_message' => \$candidateMessage,
        ]);
    }
",
    'Interview' => "
    public function application(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(JobApplication::class, 'job_application_id');
    }

    public function scheduledBy(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class, 'scheduled_by');
    }

    public function feedback(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(InterviewFeedback::class);
    }
",
    'JobOffer' => "
    public function application(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(JobApplication::class, 'job_application_id');
    }

    public function createdBy(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class, 'created_by');
    }
",
    'Resume' => "
    public function user(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class);
    }

    public function template(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(ResumeTemplate::class, 'resume_template_id');
    }

    public function sections(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(ResumeSection::class)->orderBy('sort_order');
    }

    public function versions(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(ResumeVersion::class);
    }

    public function downloads(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(ResumeDownload::class);
    }

    public function createVersion(string \$via = 'manual'): \\App\\Models\\ResumeVersion
    {
        \$number = (\$this->versions()->max('version_number') ?? 0) + 1;
        return \$this->versions()->create([
            'version_number' => \$number,
            'content' => \$this->content,
            'created_via' => \$via,
        ]);
    }
",
    'SubscriptionPlan' => "
    public function features(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(PlanFeature::class);
    }

    public function subscriptions(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(Subscription::class);
    }

    public function featureValue(string \$key, \$default = null)
    {
        return \$this->features->firstWhere('feature_key', \$key)?->value ?? \$default;
    }

    public function featureLimit(string \$key): ?int
    {
        return \$this->features->firstWhere('feature_key', \$key)?->limit_value;
    }
",
    'Subscription' => "
    public function user(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class);
    }

    public function plan(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function usages(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(SubscriptionUsage::class);
    }

    public function scopeActive(\\Illuminate\\Database\\Eloquent\\Builder \$q): \\Illuminate\\Database\\Eloquent\\Builder
    {
        return \$q->whereIn('status', ['active', 'trialing'])->where('ends_at', '>', now());
    }

    public function isActive(): bool
    {
        return in_array(\$this->status, ['active', 'trialing']) && \$this->ends_at?->isFuture();
    }

    public function consume(string \$featureKey, int \$amount = 1): bool
    {
        \$limit = \$this->plan?->featureLimit(\$featureKey);
        if (\$limit === null) return true; // unlimited
        \$usage = \$this->usages()->firstOrCreate(['feature_key' => \$featureKey]);
        if (\$usage->used + \$amount > \$limit) return false;
        \$usage->increment('used', \$amount);
        return true;
    }

    public function remaining(string \$featureKey): ?int
    {
        \$limit = \$this->plan?->featureLimit(\$featureKey);
        if (\$limit === null) return null;
        \$used = \$this->usages()->where('feature_key', \$featureKey)->value('used') ?? 0;
        return max(0, \$limit - \$used);
    }
",
    'Payment' => "
    public function user(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class);
    }

    public function coupon(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(Coupon::class);
    }

    public function invoice(): \\Illuminate\\Database\\Eloquent\\Relations\\HasOne
    {
        return \$this->hasOne(Invoice::class);
    }

    public function payable(): \\Illuminate\\Database\\Eloquent\\Relations\\MorphTo
    {
        return \$this->morphTo();
    }
",
    'Conversation' => "
    public function members(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsToMany
    {
        return \$this->belongsToMany(User::class, 'conversation_members')
            ->withPivot(['last_read_at', 'is_muted', 'left_at'])->withTimestamps();
    }

    public function messages(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(Message::class)->latest();
    }

    public function application(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(JobApplication::class, 'job_application_id');
    }

    public function unreadCountFor(User \$user): int
    {
        \$lastRead = \$this->members()->where('user_id', \$user->id)->first()?->pivot?->last_read_at;
        return \$this->messages()->where('sender_id', '!=', \$user->id)
            ->when(\$lastRead, fn (\$q) => \$q->where('created_at', '>', \$lastRead))->count();
    }
",
    'Message' => "
    public function conversation(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(Conversation::class);
    }

    public function sender(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class, 'sender_id');
    }

    public function attachments(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(MessageAttachment::class);
    }

    public function reads(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(MessageRead::class);
    }
",
    'CompanyMember' => "
    public function company(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(Company::class);
    }

    public function user(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class);
    }
",
    'Skill' => "
    public function jobs(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsToMany
    {
        return \$this->belongsToMany(Job::class, 'job_skills')->withTimestamps();
    }
",
    'JobCategory' => "
    public function subcategories(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(JobSubcategory::class)->orderBy('sort_order');
    }

    public function jobs(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(Job::class, 'job_category_id');
    }
",
    'JobSubcategory' => "
    public function category(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(JobCategory::class, 'job_category_id');
    }
",
    'Setting' => "
    public static function get(string \$key, \$default = null)
    {
        return cache()->rememberForever('setting:' . \$key, function () use (\$key, \$default) {
            \$row = static::where('key', \$key)->first();
            return \$row ? static::castValue(\$row) : \$default;
        });
    }

    public static function set(string \$key, \$value, string \$type = 'string', string \$group = 'general', bool \$isPublic = false): void
    {
        static::updateOrCreate(['key' => \$key], [
            'value' => is_array(\$value) ? json_encode(\$value) : \$value,
            'type' => \$type, 'group' => \$group, 'is_public' => \$isPublic,
        ]);
        cache()->forget('setting:' . \$key);
    }

    protected static function castValue(Setting \$row)
    {
        return match (\$row->type) {
            'boolean' => filter_var(\$row->value, FILTER_VALIDATE_BOOLEAN),
            'integer', 'int' => (int) \$row->value,
            'float', 'decimal' => (float) \$row->value,
            'json', 'array' => json_decode(\$row->value, true),
            default => \$row->value,
        };
    }
",
    'FeatureFlag' => "
    public static function enabled(string \$key): bool
    {
        return cache()->rememberForever('feature:' . \$key, function () use (\$key) {
            \$flag = static::where('key', \$key)->first();
            return \$flag ? (bool) \$flag->is_enabled : true;
        });
    }

    public static function setEnabled(string \$key, bool \$enabled): void
    {
        static::where('key', \$key)->update(['is_enabled' => \$enabled]);
        cache()->forget('feature:' . \$key);
    }
",
    'Blog' => "
    public function category(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    public function author(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished(\\Illuminate\\Database\\Eloquent\\Builder \$q): \\Illuminate\\Database\\Eloquent\\Builder
    {
        return \$q->where('status', 'published')->whereNotNull('published_at');
    }
",
    'SupportTicket' => "
    protected static function booted(): void
    {
        static::creating(function (SupportTicket \$ticket) {
            if (blank(\$ticket->ticket_number)) {
                \$ticket->ticket_number = 'TKT-' . strtoupper(\\Illuminate\\Support\\Str::random(8));
            }
        });
    }

    public function user(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class);
    }

    public function category(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(SupportCategory::class, 'support_category_id');
    }

    public function messages(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(SupportTicketMessage::class);
    }
",
    'SupportTicketMessage' => "
    public function ticket(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(SupportTicket::class, 'support_ticket_id');
    }

    public function user(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class);
    }
",
    'ApplicationStatusHistory' => "
    public function application(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(JobApplication::class, 'job_application_id');
    }

    public function changedBy(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class, 'changed_by');
    }
",
    'ApplicationAnswer' => "
    public function application(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(JobApplication::class, 'job_application_id');
    }

    public function question(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(JobScreeningQuestion::class, 'job_screening_question_id');
    }
",
    'ApplicationNote' => "
    public function application(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(JobApplication::class, 'job_application_id');
    }

    public function author(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class, 'author_id');
    }
",
    'JobScreeningQuestion' => "
    public function job(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(Job::class);
    }
",
    'Invoice' => "
    protected static function booted(): void
    {
        static::creating(function (Invoice \$invoice) {
            if (blank(\$invoice->invoice_number)) {
                \$invoice->invoice_number = 'INV-' . date('Ymd') . '-' . strtoupper(\\Illuminate\\Support\\Str::random(6));
            }
        });
    }

    public function user(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(User::class);
    }

    public function payment(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(Payment::class);
    }

    public function items(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(InvoiceItem::class);
    }
",
    'Coupon' => "
    public function usages(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany
    {
        return \$this->hasMany(CouponUsage::class);
    }

    public function isValidFor(User \$user, float \$amount): bool
    {
        if (!\$this->is_active) return false;
        if (\$this->starts_at && \$this->starts_at->isFuture()) return false;
        if (\$this->expires_at && \$this->expires_at->isPast()) return false;
        if (\$this->usage_limit && \$this->used_count >= \$this->usage_limit) return false;
        if (\$this->min_order && \$amount < \$this->min_order) return false;
        if (\$this->applies_to !== 'all' && \$this->applies_to !== \$user->user_type) return false;
        return true;
    }

    public function discountFor(float \$amount): float
    {
        \$discount = \$this->type === 'percentage'
            ? \$amount * (\$this->value / 100)
            : min(\$this->value, \$amount);
        if (\$this->max_discount) \$discount = min(\$discount, \$this->max_discount);
        return round(\$discount, 2);
    }
",
    'CandidateSkill' => "
    public function skill(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(Skill::class);
    }

    public function profile(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo
    {
        return \$this->belongsTo(CandidateProfile::class, 'candidate_profile_id');
    }
",
];

$dir = __DIR__ . '/../app/Models';
$count = 0;
foreach ($relations as $class => $code) {
    $file = "$dir/$class.php";
    if (!file_exists($file)) { echo "MISSING $class\n"; continue; }
    $content = file_get_contents($file);
    // Remove last closing brace and append methods
    $pos = strrpos($content, '}');
    if ($pos === false) { echo "BAD $class\n"; continue; }
    $content = substr($content, 0, $pos) . $code . "}\n";
    file_put_contents($file, $content);
    $count++;
}
echo "Injected relations into $count models\n";
