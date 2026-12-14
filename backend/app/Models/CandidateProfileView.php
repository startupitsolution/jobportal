<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CandidateProfileView extends Model
{
    use HasFactory;

    protected $table = 'candidate_profile_views';

    protected $fillable = [
        'candidate_profile_id', 'viewer_id', 'ip_address',
    ];
}