<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CmsSubModules extends Model
{
    protected $fillable = [
        'cms_modules_id',
        'name',
        'slug',
    ];

    public function module()
    {
        return $this->belongsTo(CmsModules::class, 'cms_modules_id');
    }


    public function pages()
    {
        return $this->hasMany(CmsPages::class , 'cms_page_id');
    }



}
