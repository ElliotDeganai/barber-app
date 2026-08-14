<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Avis clients affichés sur la page d'accueil.
 * Saisis à la main par le barbier depuis le back office : ce ne sont pas des
 * avis collectés automatiquement, il choisit ce qu'il met en avant.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('author', 80);
            $table->string('role', 80)->nullable();      // « Client depuis 3 ans »
            $table->text('quote');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->unsignedTinyInteger('avatar_seed')->default(1);   // 1-6 : variante d'avatar SVG
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
    }
};
