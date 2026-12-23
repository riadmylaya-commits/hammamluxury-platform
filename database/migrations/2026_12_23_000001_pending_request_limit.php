<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Plafond de demandes en attente par client : réglage saisi dans l'Admin et empreinte de la connexion d'origine d'une demande. */
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $t) {
            $t->string('key', 60)->primary();
            $t->string('value', 190)->nullable();
            $t->foreignId('updated_by')->nullable();
            $t->timestamps();
        });
        Schema::table('bookings', function (Blueprint $t) {
            $t->char('origin_hash', 32)->nullable();
            $t->index(['email', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->dropIndex(['email', 'status']);
            $t->dropColumn('origin_hash');
        });
        Schema::dropIfExists('platform_settings');
    }
};
