<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlogCategory extends Model
{
    protected $fillable = [
        'store_id',
        'blog_category_title',
        'blog_category_slug',
        'description',
        'category',
        'is_active',

    ];

    public function blogs()
    {
        return $this->hasMany(Blog::class , 'blog_category_id');
    }

    protected $casts = [
        'category' => 'array',
    ];

}
