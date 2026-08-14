<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Les clés de réglages passent de « home.hero.title » à « home_hero_title ».
 *
 * Pourquoi : Laravel traite le point comme un séparateur de tableau imbriqué.
 * Avec une clé à points, $request->file('images.home.hero.image') cherche
 * images > home > hero > image et ne trouve jamais le fichier, la règle de
 * validation « images.* » ne résout pas, et data_get() échoue de même.
 * Des clés plates suppriment la classe de bug entière.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('site_settings')->where('key', 'like', '%.%')->get() as $setting) {
            $flat = str_replace('.', '_', $setting->key);

            // Si la clé plate existe déjà (seeder rejoué), on garde celle-là
            // et on supprime le doublon pointé plutôt que de violer l'unicité.
            $exists = DB::table('site_settings')->where('key', $flat)->exists();

            $exists
                ? DB::table('site_settings')->where('id', $setting->id)->delete()
                : DB::table('site_settings')->where('id', $setting->id)->update(['key' => $flat]);
        }
    }

    public function down(): void
    {
        // Retour arrière volontairement non implémenté : réintroduire les points
        // remettrait le bug en place.
    }
};
