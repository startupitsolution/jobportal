<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResumeTemplate extends Model
{
    use HasFactory;

    protected $table = 'resume_templates';

    protected $fillable = [
        'name', 'slug', 'preview_image', 'description', 'category', 'is_premium', 'is_active', 'is_ats_friendly', 'config', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
            'is_premium' => 'boolean',
            'is_active' => 'boolean',
            'is_ats_friendly' => 'boolean',
        ];
    }

    public function resumes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Resume::class, 'resume_template_id');
    }
}