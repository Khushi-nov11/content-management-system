<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuItems extends Model
{
    protected $fillable = [
        'menu_category_id',
        'item_title',
        'item_url',
        'display_order',

    ];
}
