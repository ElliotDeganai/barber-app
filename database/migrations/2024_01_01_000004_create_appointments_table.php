<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // §4, §5 Réservation et contre-proposition
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();

            $table->dateTime('starts_at');
            $table->dateTime('ends_at');                  // starts_at + duration_min
            $table->unsignedSmallInteger('duration_min'); // copie figée de la prestation

            $table->string('status')->default('pending')->index();
            // pending | confirmed | refused | cancelled
            // counter_proposed | counter_accepted | counter_refused | completed

            // §6 Pricing figé à la validation finale
            $table->decimal('service_price', 8, 2);
            $table->decimal('debt_snapshot', 8, 2)->default(0);
            $table->decimal('total_due', 8, 2);

            $table->text('client_comment')->nullable();
            $table->text('admin_note')->nullable();

            // Log d'acceptation des conditions (pop-up obligatoire §4)
            $table->timestamp('terms_accepted_at')->nullable();
            $table->string('terms_accepted_ip')->nullable();

            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('cancelled_by')->nullable();   // client | admin

            $table->timestamps();

            $table->index(['starts_at', 'status']);
        });

        // 1 à 3 créneaux alternatifs proposés par le barbier
        Schema::create('appointment_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->boolean('is_accepted')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_proposals');
        Schema::dropIfExists('appointments');
    }
};
