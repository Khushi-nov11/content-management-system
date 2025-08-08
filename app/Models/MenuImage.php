<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuImage extends Model
{
    protected $fillable = [
        'menu_item_id',
        'image',
        'title',
        'description',
        'buttons',

    ];
    protected $casts = [
        'buttons' => 'array',
    ];
}
