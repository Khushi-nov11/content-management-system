<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestimonialItems extends Model
{
   protected $fillable = [
    'testimonial_section_id',
    'author_name',
    'author_position',
    'image',
    'image_type',
    'review',
    'display_order',
    'is_active',

   ];
   public function testimonialSection()
   {
       return $this->belongsTo(TestimonialSection::class , 'testimonial_section_id');
   }
}
