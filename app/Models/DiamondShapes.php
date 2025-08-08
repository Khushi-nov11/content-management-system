<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiamondShapes extends Model
{
    protected $fillable = [
        'diamond_icon_section_id',
        'icon_image',
        'icon_title',
        'icon_url',
    ];

    public function diamondShapes()
    {
        return $this->belongsTo(DiamondIconSection::class, 'diamond_icon_section_id');
    }
}
