<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AvailabilityException extends Model
{
    protected $fillable = ['type', 'start_date', 'end_date', 'start_time', 'end_time', 'label'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date'];

    public function scopeCovering($query, $date)
    {
        return $query->where('start_date', '<=', $date)->where('end_date', '>=', $date);
    }
}
