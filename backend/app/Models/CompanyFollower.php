<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyFollower extends Model
{
    use HasFactory;

    protected $table = 'company_followers';

    protected $fillable = [
        'company_id', 'user_id',
    ];
}