<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branding extends Model
{
    protected $fillable = [
        'branding_id',
        'store_id',
        'logo_path',
        'favicon',
        'bg_color',
        'heading_font',
        'body_font',
        'primary_color',
        'secondary_color',
        'font_style',
        'tone_of_voice',
        'tagline',
        'branding_contact',
        'is_active',
    ];
    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}
