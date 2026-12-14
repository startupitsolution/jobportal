<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResumeDownload extends Model
{
    use HasFactory;

    protected $table = 'resume_downloads';

    protected $fillable = [
        'resume_id', 'user_id', 'format',
    ];
}