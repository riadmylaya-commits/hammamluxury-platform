<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Marque posée juste avant la remise au serveur d'envoi : un envoi interrompu n'est jamais rejoué à l'aveugle.
        Schema::table('booking_notifications', function (Blueprint $table) {
            $table->timestamp('sending_at')->nullable();
        });

        // Retours du service d'envoi sans identifiant fiable : à vérifier à la main, jamais attribués automatiquement.
        Schema::create('mail_returns', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20);
            $table->string('recipient');
            $table->string('type', 60);
            $table->string('reason', 500)->nullable();
            $table->string('provider_ref')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->index('handled_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_returns');
        Schema::table('booking_notifications', function (Blueprint $table) {
            $table->dropColumn('sending_at');
        });
    }
};
