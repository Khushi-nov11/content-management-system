<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceSection extends Model
{
    protected  $fillable = [
        'store_id',
        'cms_page_id',
        'section_title',
        'headtitle',
        'description',
        'is_active',
        'display_order'

    ];

    public function serviceItems()
    {
        return $this->hasMany(ServiceItems::class, 'service_section_id');
    }
}
