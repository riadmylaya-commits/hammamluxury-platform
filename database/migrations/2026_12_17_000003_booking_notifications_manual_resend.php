<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Renvoi manuel autorisé par un administrateur : une seule fois par e-mail, avec son auteur.
        Schema::table('booking_notifications', function (Blueprint $table) {
            $table->timestamp('resent_at')->nullable();
            $table->foreignId('resent_by')->nullable()->constrained('users')->nullOnDelete();
        });
        // Envois interrompus déjà constatés : même état « remise incertaine » que les suivants.
        DB::table('booking_notifications')->where('status', 'failed')->where('error', 'like', 'Envoi interrompu avant confirmation%')
            ->update(['status' => 'uncertain']);
    }

    public function down(): void
    {
        DB::table('booking_notifications')->where('status', 'uncertain')->update(['status' => 'failed']);
        Schema::table('booking_notifications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('resent_by');
            $table->dropColumn('resent_at');
        });
    }
};
