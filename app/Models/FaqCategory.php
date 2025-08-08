<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaqCategory extends Model
{
    protected $fillable = [
        'store_id',
        'faq_category_title',
        'faq_category_slug',
        'headtitle',
        'description',
        'is_active',
    ];
    public function faqs()
    {
        return $this->hasMany(Faq::class, 'faq_category_id');
    }
}
