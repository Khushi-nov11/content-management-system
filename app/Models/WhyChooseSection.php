<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhyChooseSection extends Model
{
    protected $fillable = [
        'store_id',
        'cms_page_id',
        'section_title',
        'title',
        'is_active',
        'display_order',
    ];

    public function why_choose_left_sections()
    {
        return $this->hasMany(WhyChooseLeftSection::class ,'why_choose_section_id');
    }

    public function why_choose_right_sections()
    {
        return $this->hasMany(WhyChooseRightSection::class ,'why_choose_section_id');
    }


}
