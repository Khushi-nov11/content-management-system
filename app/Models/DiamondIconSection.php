<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiamondIconSection extends Model
{
    protected $fillable = [

        'store_id',
        'cms_page_id',
        'section_title',
        'title',
        'description',

        'buttons',

        'display_order',
        'is_active',
    ];
    public function shapes()
    {
        return $this->hasMany(DiamondShapes::class, 'diamond_icon_section_id');
    }

    protected $casts = [
        'buttons' => 'array',
    ];
}
