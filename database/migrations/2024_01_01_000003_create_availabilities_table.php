<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // §3 Horaires récurrents par jour de semaine (0 = dimanche ... 6 = samedi)
        Schema::create('availabilities', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('weekday');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_open')->default(true);
            $table->timestamps();

            $table->unique(['weekday', 'start_time']);
        });

        // Pauses récurrentes (ex : 13–14 tous les jours ouvrés)
        Schema::create('availability_breaks', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('weekday');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('label')->nullable();
            $table->timestamps();
        });

        // Exceptions datées : congés (type=closed) ou ouverture spéciale (type=open)
        Schema::create('availability_exceptions', function (Blueprint $table) {
            $table->id();
            $table->string('type');                 // closed | open
            $table->date('start_date');
            $table->date('end_date');
            $table->time('start_time')->nullable(); // requis si type = open
            $table->time('end_time')->nullable();
            $table->string('label')->nullable();
            $table->timestamps();

            $table->index(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('availability_exceptions');
        Schema::dropIfExists('availability_breaks');
        Schema::dropIfExists('availabilities');
    }
};
