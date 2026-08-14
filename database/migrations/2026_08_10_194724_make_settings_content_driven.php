<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Le contenu du site devient entièrement pilotable depuis /admin.
 *
 * Avant : les libellés et les aides vivaient dans un fichier de configuration,
 * donc ajouter un champ imposait un redéploiement. Après : tout est en base.
 * `site_settings` porte à la fois les paramètres métier et le contenu éditorial,
 * `setting_groups` porte les sections affichées dans le back office.
 *
 * Les blocs de contenu existants sont migrés en réglages dont la clé suit le
 * format « page.section.champ », puis la table content_blocks est supprimée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('setting_groups', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();       // home_hero, booking, pricing...
            $table->string('label');                   // « Bandeau principal »
            $table->text('help')->nullable();          // « Le grand bloc en haut de la page »
            $table->string('scope', 20)->default('content');  // content | settings
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->text('help')->nullable()->after('label');
            $table->unsignedSmallInteger('position')->default(0)->after('help');
            // Un réglage système ne peut pas être supprimé depuis le back office :
            // le code s'appuie dessus (délais, tarifs).
            $table->boolean('is_system')->default(false)->after('position');
        });

        // Reprise des blocs de contenu existants
        if (Schema::hasTable('content_blocks')) {
            foreach (DB::table('content_blocks')->get() as $block) {
                $key = "{$block->page}.{$block->section}.{$block->key}";

                DB::table('site_settings')->updateOrInsert(
                    ['key' => $key],
                    [
                        'value'      => $block->image_path ?: ($block->icon ?: $block->value),
                        'type'       => $block->image_path ? 'image' : ($block->icon ? 'icon' : $block->type),
                        'group'      => "{$block->page}_{$block->section}",
                        'label'      => ucfirst(str_replace('_', ' ', $block->key)),
                        'position'   => $block->position,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            }

            Schema::dropIfExists('content_blocks');
        }
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['help', 'position', 'is_system']);
        });

        Schema::dropIfExists('setting_groups');

        Schema::create('content_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('page', 40);
            $table->string('section', 40);
            $table->string('key', 40);
            $table->string('type')->default('text');
            $table->text('value')->nullable();
            $table->string('icon')->nullable();
            $table->string('image_path')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->unique(['page', 'section', 'key']);
        });
    }
};
