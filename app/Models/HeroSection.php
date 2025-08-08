<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class HeroSection extends Model
{
    protected $fillable = [

        'store_id',
        'cms_page_id',
        'section_title',
        'display_order',

        //Media
        'file',
        'file_type',

        //Text
        'title',
        'subtitle',

       'buttons',
        //is_active
        'is_active',

    ];

    protected $casts = [
        'file' => 'array',
        'file_type' => 'array',
        'buttons' => 'array',
        'is_active' => 'boolean',
    ];




}
