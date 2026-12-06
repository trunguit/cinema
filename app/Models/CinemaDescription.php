<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CinemaDescription extends Model
{
    protected $table = 'cinema_descriptions';

    protected $fillable = [
        'record_id',
        'language_code',
        'name',
        'address',
        'desc_short',
        'description',
        'meta_title',
        'meta_description',
        'meta_keyword',
        'meta_robots',
        'slug',
    ];
}
