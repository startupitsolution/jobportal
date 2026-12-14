<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResumeVersion extends Model
{
    use HasFactory;

    protected $table = 'resume_versions';

    protected $fillable = [
        'resume_id', 'version_number', 'content', 'created_via',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
        ];
    }
}