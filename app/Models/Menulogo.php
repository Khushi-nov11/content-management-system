<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menulogo extends Model
{
    protected $fillable = [
        'store_id',
        'logo',
        'icon',
        'icon_url',
    ];
}
