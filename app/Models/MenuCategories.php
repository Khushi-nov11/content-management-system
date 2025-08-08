<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuCategories extends Model
{
    protected $fillable = [

        'nav_menu_id',
        'category_title',
        'display_order',
    ];
}
