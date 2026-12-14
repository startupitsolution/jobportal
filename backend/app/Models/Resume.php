<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Resume extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'resumes';

    protected $fillable = [
        'user_id', 'resume_template_id', 'title', 'content', 'layout_config', 'font_family', 'accent_color', 'is_primary', 'is_draft', 'completeness',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'layout_config' => 'array',
            'is_primary' => 'boolean',
            'is_draft' => 'boolean',
        ];
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function template(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ResumeTemplate::class, 'resume_template_id');
    }

    public function sections(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ResumeSection::class)->orderBy('sort_order');
    }

    public function versions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ResumeVersion::class);
    }

    public function downloads(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ResumeDownload::class);
    }

    public function createVersion(string $via = 'manual'): \App\Models\ResumeVersion
    {
        $number = ($this->versions()->max('version_number') ?? 0) + 1;
        return $this->versions()->create([
            'version_number' => $number,
            'content' => $this->content,
            'created_via' => $via,
        ]);
    }
}
