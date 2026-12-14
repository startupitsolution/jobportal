<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobSubcategory extends Model
{
    use HasFactory;

    protected $table = 'job_subcategories';

    protected $fillable = [
        'job_category_id', 'name', 'slug', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(JobCategory::class, 'job_category_id');
    }
}
