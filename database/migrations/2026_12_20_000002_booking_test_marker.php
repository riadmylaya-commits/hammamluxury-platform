<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Réservation d'essai sur un établissement réel : conservée, mais hors disponibilités, statistiques et finances. */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->boolean('is_test')->default(false)->index();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn('is_test'));
    }
};
