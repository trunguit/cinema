<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductDescription extends Model
{
    protected $table = 'product_descriptions';

    protected $fillable = [
        'record_id',
        'language_code',
        'name',
        'description',
        'slug',
    ];
}
