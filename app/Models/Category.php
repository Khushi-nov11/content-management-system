<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'custom_title', 'is_active'];

    public function categoryHero()
    {
        return $this->hasOne(CategoryHero::class);
    }
}
