<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CmsModules extends Model
{
    protected $fillable = [
        'name',
        'slug',
    ];

    public function submodules()
    {
        return $this->hasMany(CmsSubModules::class, 'cms_modules_id');
    }
}
