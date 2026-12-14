<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyGallery extends Model
{
    use HasFactory;

    protected $table = 'company_galleries';

    protected $fillable = [
        'company_id', 'image_path', 'caption', 'sort_order',
    ];
}