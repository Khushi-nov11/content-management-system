<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CollectionItems extends Model
{
    protected $fillable = [
        'collection_section_id',
        'title',
        'subtitle',
        'file',
        'file_type',
        'file_url',

        'display_order',

    ];
  
    public function collectionSection()
    {
        return $this->belongsTo(CollectionSection::class , 'collection_section_id');
    }
}
