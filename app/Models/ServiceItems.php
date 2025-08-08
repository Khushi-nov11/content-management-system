<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceItems extends Model
{
    protected $fillable = [
        'service_section_id',
        'image',
        'title',
        'service_description',
        'is_active',
    ];


    public function serviceSection()
    {
        return $this->belongsTo(ServiceSection::class, 'service_section_id');
    }
}
