<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialItems extends Model
{
    protected $fillable = [
        'social_section_id',
        'social_icon',
        'social_url',
        'is_active',
    ];
    public function socialSection()
    {
        return $this->belongsTo(SocialSection::class, 'social_section_id');
    }
}
