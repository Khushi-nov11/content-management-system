<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExploreSection extends Model
{
    protected $fillable = [
        'store_id',
        'cms_page_id',
        'file',
        'file_type',
        'title',
        'description',
        'quote',
        'buttons',
        'display_order',
        'is_active'
    ];

    protected $casts = [
        'buttons' => 'array',
        'is_active' => 'boolean',
      
    ];
}
