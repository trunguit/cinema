<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CategoryDescription extends Model
{
    protected $fillable = [
        'record_id',
        'language_code',
        'name',
        'tagline',
        'desc_short',
        'description',
        'meta_title',
        'meta_description',
        'meta_keyword',
        'meta_robots',
        'slug',
    ];
}
