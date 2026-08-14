<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('client')->index();      // client | admin
            $table->string('phone')->nullable();

            // Social login (Insta / FB / TikTok) — cf. §1
            $table->string('provider', 20)->nullable();
            $table->string('provider_id', 100)->nullable();

            // Client "offline" créé par le barbier : pas de mot de passe, accès par lien magique
            $table->boolean('is_offline')->default(false);

            // §7 Dettes
            $table->decimal('debt_amount', 8, 2)->default(0);
            $table->text('debt_note')->nullable();

            // §9 Blocage
            $table->boolean('is_blocked')->default(false);
            $table->text('block_reason')->nullable();
            $table->timestamp('blocked_at')->nullable();

            // §8 Fidélité — compteur dénormalisé, recalculé par LoyaltyService
            $table->unsignedInteger('visits_count')->default(0);
            $table->timestamp('last_completed_at')->nullable();

            $table->index(['provider', 'provider_id']);
        });

        Schema::create('magic_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->string('channel')->default('email');   // email | sms
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('magic_links');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role', 'phone', 'provider', 'provider_id', 'is_offline',
                'debt_amount', 'debt_note',
                'is_blocked', 'block_reason', 'blocked_at',
                'visits_count', 'last_completed_at',
            ]);
        });
    }
};
