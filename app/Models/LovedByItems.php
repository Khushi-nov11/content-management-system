<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LovedByItems extends Model
{
    protected $fillable = [
        'loved_by_section_id',
        'file',
        'file_type',
        'file_url',
        'is_active'

    ];

    public function lovedBySection()
    {
        return $this->belongsTo(LovedBySection::class, 'loved_by_section_id');
    }
}
