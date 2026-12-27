<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Anciens e-mails non distribués des réservations d'essai : conservés dans l'historique, plus jamais renvoyés. */
    public function up(): void
    {
        Schema::table('booking_notifications', function (Blueprint $t) {
            $t->timestamp('resend_blocked_at')->nullable();
        });
        DB::table('booking_notifications')
            ->whereIn('status', ['failed', 'uncertain', 'bounced'])
            ->whereIn('booking_id', DB::table('bookings')->where('is_test', true)->select('id'))
            ->update(['resend_blocked_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('booking_notifications', function (Blueprint $t) {
            $t->dropColumn('resend_blocked_at');
        });
    }
};
