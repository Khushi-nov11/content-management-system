<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FooterLinks extends Model
{
  protected $fillable = [
    'footer_section_id',
    'title',
    'subtitle',
    'url',
    'title_color',
    'display_order',
  ];

  public function footerSection()
  {
    return $this->belongsTo(FooterSections::class , 'footer_section_id');
  }
}
