<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BannerDescription extends Model
{
    protected $table = 'banner_descriptions';

    protected $fillable = [
        'record_id',
        'language_code',
        'name',
        'desc_short',
        'slug',
    ];
}
