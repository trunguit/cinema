<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomDescription extends Model
{
    protected $table = 'room_descriptions';

    protected $fillable = [
        'record_id',
        'language_code',
        'name',
        'slug',
    ];
}
