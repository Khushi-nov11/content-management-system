<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CategoryHero extends Model
{
    protected $fillable = [
        'store_id',
        'category_id',
        'slug',
        'category_title',
        'title',
        'description',
        'file',
        'file_type',
        'buttons',
        'is_active',

    ];
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    protected $casts = [
        'buttons' => 'array',
        'is_active' => 'boolean',
    ];
}
