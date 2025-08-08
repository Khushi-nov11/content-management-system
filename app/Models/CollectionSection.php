<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CollectionSection extends Model
{
    protected $fillable = [
        'store_id',
        'cms_page_id',
        'section_title',

        'display_order',
        'is_active',
    ];

    protected $casts = [

        'is_active' => 'boolean',
    ];

    public function items()
    {
        return $this->hasMany(CollectionItems::class , 'collection_section_id');
    }
}
