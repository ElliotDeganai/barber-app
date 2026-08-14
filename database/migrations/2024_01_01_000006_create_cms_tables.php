<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Reprise du pattern CMS FreshFeed : contenu éditable depuis /admin
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('text');  // text | textarea | image | icon | number | boolean | json
            $table->string('group')->default('general');
            $table->string('label')->nullable();
            $table->timestamps();
        });

        // Blocs de contenu par page/section : texte, image, icône
        Schema::create('content_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('page', 40);       // home | gallery | products | legal ...
            $table->string('section', 40);    // hero | intro | cta ...
            $table->string('key', 40);
            $table->string('type')->default('text');
            $table->text('value')->nullable();
            $table->string('icon')->nullable();      // nom d'icône Tabler
            $table->string('image_path')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->unique(['page', 'section', 'key']);
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();     // mentions-legales | rgpd | cookies | annulation
            $table->string('title');
            $table->longText('body')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
        Schema::dropIfExists('content_blocks');
        Schema::dropIfExists('site_settings');
    }
};
