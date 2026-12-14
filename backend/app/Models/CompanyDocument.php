<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyDocument extends Model
{
    use HasFactory;

    protected $table = 'company_documents';

    protected $fillable = [
        'company_id', 'title', 'type', 'file_path', 'file_name', 'status', 'review_notes',
    ];
}