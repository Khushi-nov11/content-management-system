<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FooterSections extends Model
{
    protected $fillable = [
        'store_id',
        'title',
        'title_color',
        'logo',
        'display_order',
        'footer_copyright_title',
        'is_active',
    ];

    public function links()
    {
        return $this->hasMany(FooterLinks::class , 'footer_section_id');
    }
}
