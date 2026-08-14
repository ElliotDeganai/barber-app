<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Service extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'base_price',
        'duration_min', 'is_active', 'position',
    ];

    protected $casts = [
        'is_active'    => 'boolean',
        'base_price'   => 'decimal:2',
        'duration_min' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Service $service) {
            $service->slug = $service->slug ?: Str::slug($service->name);
        });
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ServicePhoto::class)->orderBy('position');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('position');
    }
}
