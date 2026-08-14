<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ContentBlock extends Model
{
    protected $fillable = [
        'page', 'section', 'key', 'type', 'value',
        'icon', 'image_path', 'position', 'is_published',
    ];

    protected $casts = ['is_published' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn (ContentBlock $b) => Cache::forget("content.{$b->page}"));
        static::deleted(fn (ContentBlock $b) => Cache::forget("content.{$b->page}"));
    }

    /**
     * Renvoie le contenu d'une page sous la forme :
     * ['hero' => ['title' => [...], 'subtitle' => [...]], 'cta' => [...]]
     */
    public static function forPage(string $page): array
    {
        return Cache::rememberForever("content.{$page}", function () use ($page) {
            return static::where('page', $page)
                ->where('is_published', true)
                ->orderBy('position')
                ->get()
                ->groupBy('section')
                ->map(fn ($blocks) => $blocks->keyBy('key')->map(fn ($b) => [
                    'type'  => $b->type,
                    'value' => $b->value,
                    'icon'  => $b->icon,
                    'image' => $b->image_path,
                ]))
                ->toArray();
        });
    }
}
