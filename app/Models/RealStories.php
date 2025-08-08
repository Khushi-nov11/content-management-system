<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RealStories extends Model
{
    protected $fillable = [
        'store_id',
        'cms_page_id',
        'title',
        'description',
        'display_order',
        'is_active',
    ];

    public function storyItems()
    {
        return $this->hasMany(RealStoryItems::class, 'real_stories_id');
    }
}
