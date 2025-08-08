<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Newsletter extends Model
{
    protected $fillable = [
        'store_id',
        'title',
        'subtitle',
        'email',
        'description',
        'buttons',
        'display_order',
        'is_active',
    ];
    protected $casts = [
        'buttons' => 'array',
    ];

}
