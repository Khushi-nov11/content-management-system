<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhyChooseLeftSection extends Model
{
    protected $fillable =[

        'why_choose_section_id',
        'section_title',
        'title',
        'file',
        'file_type',
        'subtitle',
        'description',
        'buttons'
    ];

    public function whyChooseSection()
    {
        return $this->belongsTo(WhyChooseSection::class , 'why_choose_section_id');
    }

    protected $casts = [
        'buttons' => 'array',
    ];
}
