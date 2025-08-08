<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Blog extends Model
{
    protected $fillable = [

        'blog_category_id',
        'blog_category_slug',
        'blog_title',
        'blog_description',
        'images',
        'status',
        'is_active',

    ];

    protected $casts = [
        'images' => 'array',
    ];

    public function blogCategory()
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }
}
