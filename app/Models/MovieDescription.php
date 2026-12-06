<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovieDescription extends Model
{
    protected $table = 'movie_descriptions';

    protected $fillable = [
        'record_id',
        'language_code',
        'name',
        'desc_short',
        'description',
        'meta_title',
        'meta_description',
        'meta_keyword',
        'meta_robots',
        'slug',
    ];
}
