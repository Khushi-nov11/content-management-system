<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RealStoryItems extends Model
{
    protected $fillable = [
        'real_stories_id',
        'file',
        'file_url',
        'story_title',
        'story_description',

    ];
    protected $casts = [
        'file' => 'json',
    ];


}
