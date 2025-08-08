<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestimonialSection extends Model
{
    protected $fillable = ['store_id', 'cms_page_id', 'title', 'description','display_order', 'is_active', ];
    public function Testimonialitems()
    {
        return $this->hasMany(TestimonialItems::class , 'testimonial_section_id');
    }
}
