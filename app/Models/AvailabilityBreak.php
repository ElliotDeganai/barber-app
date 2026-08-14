<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AvailabilityBreak extends Model
{
    protected $fillable = ['weekday', 'start_time', 'end_time', 'label'];

    protected $casts = ['weekday' => 'integer'];
}
