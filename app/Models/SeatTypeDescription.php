<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeatTypeDescription extends Model
{
    protected $table = 'seat_type_descriptions';

    protected $fillable = [
        'record_id',
        'language_code',
        'name',
        'slug',
    ];
}
