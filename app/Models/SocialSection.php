<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialSection extends Model
{
    protected $fillable = [
        'store_id',
     
        'title',
        'display_order',
        'is_active',
    ];
    public function socialItems()
    {
        return $this->hasMany(SocialItems::class, 'social_section_id');
    }
}
