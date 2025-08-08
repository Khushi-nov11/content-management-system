<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BannerSection extends Model
{

protected $fillable = [
    'store_id',
    'cms_page_id',
    'file',
    'file_type',
    'title',
    'description',
    'buttons',
    'bg_file',
    'bg_file_type',
    'display_order',
    'is_active',

];

protected $casts = [
    'buttons' => 'array',
  ];


}
