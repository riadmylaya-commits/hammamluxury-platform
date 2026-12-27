<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** « notification_failed:review_invite » compte 33 caractères : l'échec d'une invitation à donner un avis ne s'inscrivait pas dans l'historique. */
    public function up(): void
    {
        Schema::table('booking_events', function (Blueprint $t) {
            $t->string('type', 60)->change();
        });
    }

    public function down(): void
    {
        // Sans retour : raccourcir la colonne tronquerait ou refuserait les libellés déjà inscrits.
    }
};
