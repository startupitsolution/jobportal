<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobView extends Model
{
    use HasFactory;

    protected $table = 'job_views';

    protected $fillable = [
        'job_id', 'user_id', 'ip_address',
    ];
}