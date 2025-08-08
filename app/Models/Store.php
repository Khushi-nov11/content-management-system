<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    protected $fillable = ['store_id', 'store_name', 'slug', 'status', 'user_id', 'template_id'];

    protected $casts = [
        'category_ids' => 'array',
    ];

    public function page()
    {
        return $this->hasMany(CmsPages::class , 'cms_page_id');
    }
}
