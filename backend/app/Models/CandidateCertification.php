<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CandidateCertification extends Model
{
    use HasFactory;

    protected $table = 'candidate_certifications';

    protected $fillable = [
        'candidate_profile_id', 'name', 'issuing_organization', 'credential_id', 'credential_url', 'issue_date', 'expiry_date',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'expiry_date' => 'date',
        ];
    }
}