<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $fillable = [
        'author', 'role', 'quote', 'rating', 'avatar_seed', 'is_published', 'position',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'rating'       => 'integer',
        'avatar_seed'  => 'integer',
    ];

    public function scopePublished($query)
    {
        return $query->where('is_published', true)->orderBy('position');
    }
}
