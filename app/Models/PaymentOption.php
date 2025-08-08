<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentOption extends Model
{
    protected $fillable = [
        'store_id',
        'images',
        'is_active',

    ];

    protected $casts = [
        'images' => 'array',
        'is_active' => 'boolean',
    ];
}
