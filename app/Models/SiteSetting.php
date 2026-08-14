<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Source unique du contenu et des paramètres du site.
 *
 * Un réglage porte sa valeur ET sa documentation (libellé, aide), pour que le
 * back office reste compréhensible sans qu'aucune information ne vive dans le
 * code. Les images stockent leur chemin dans `value` et sont résolues en URL
 * publique à la lecture.
 *
 * Convention de clé :
 *   contenu   -> page_section_champ   (home_hero_title)
 *   paramètre -> nom_simple           (cancellation_hours)
 *
 * Jamais de point dans une clé : Laravel le lit comme un séparateur de tableau
 * imbriqué et casse la validation comme la récupération des fichiers.
 */
class SiteSetting extends Model
{
    protected $fillable = [
        'key', 'value', 'type', 'group', 'label', 'help', 'position', 'is_system',
    ];

    protected $casts = ['is_system' => 'boolean'];

    public const TYPES = ['text', 'textarea', 'image', 'icon', 'number', 'boolean', 'url'];

    protected static function booted(): void
    {
        static::saved(fn () => static::flush());
        static::deleted(fn () => static::flush());
    }

    public static function flush(): void
    {
        Cache::forget('site_settings');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(SettingGroup::class, 'group', 'key');
    }

    /** Chemin de stockage transformé en URL affichable. */
    public function getUrlAttribute(): ?string
    {
        return $this->type === 'image' && $this->value
            ? Storage::disk('public')->url($this->value)
            : null;
    }

    /**
     * Toutes les valeurs, en cache, images déjà résolues en URL.
     * C'est ce tableau qui est partagé à Inertia à chaque requête.
     */
    public static function all_cached(): array
    {
        return Cache::rememberForever('site_settings', function () {
            return static::all()->mapWithKeys(fn ($s) => [
                $s->key => $s->type === 'image' ? $s->url : $s->value,
            ])->toArray();
        });
    }

    public static function get(string $key, $default = null)
    {
        return static::all_cached()[$key] ?? $default;
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * Contenu d'une page sous forme arborescente, pour les vues.
     *
     * S'appuie sur la colonne `group`, pas sur le découpage de la clé : le
     * groupe « home_hero » et la clé « home_hero_title » donnent
     * ['hero' => ['title' => '...']]. Les clés restent plates en base, ce qui
     * évite tout conflit avec la notation pointée de Laravel.
     */
    public static function tree(string $page): array
    {
        $out = [];

        foreach (static::with('group')->where('group', 'like', $page . '_%')->get() as $setting) {
            $section = Str::after($setting->group, $page . '_');
            $field   = Str::after($setting->key, $setting->group . '_');

            $out[$section][$field] = $setting->type === 'image' ? $setting->url : $setting->value;
        }

        return $out;
    }
}
