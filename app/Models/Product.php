<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'photo_path',
        'price', 'vat_rate', 'is_published', 'position',
    ];

    protected $casts = [
        'price'        => 'decimal:2',
        'vat_rate'     => 'decimal:2',
        'is_published' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            $product->slug = $product->slug ?: Str::slug($product->name);
        });
    }

    public function sales(): HasMany
    {
        return $this->hasMany(ProductSale::class);
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true)->orderBy('position');
    }

    public function priceHt(): float
    {
        return round((float) $this->price / (1 + (float) $this->vat_rate / 100), 2);
    }
}
