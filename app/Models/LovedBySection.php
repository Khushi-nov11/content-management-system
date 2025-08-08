<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LovedBySection extends Model
{
   protected $fillable = [
    'store_id',
    'cms_page_id',
    'title',
    'subtitle',
    'description',
    'display_order',
    'is_active'

   ];

 public function LovedByItems()
    {
        return $this->hasMany(LovedByItems::class , 'loved_by_section_id');
    }
}
