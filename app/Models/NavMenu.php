<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NavMenu extends Model
{
    protected $fillable = [
        'store_id',
        'nav_title',
        'nav_url',
        'display_order',

    ];
}
