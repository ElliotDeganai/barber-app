<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Availability extends Model
{
    protected $fillable = ['weekday', 'start_time', 'end_time', 'is_open'];

    protected $casts = ['is_open' => 'boolean', 'weekday' => 'integer'];
}
