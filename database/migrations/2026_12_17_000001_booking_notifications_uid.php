<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_notifications', function (Blueprint $table) {
            $table->uuid('uid')->nullable()->unique();
            $table->string('provider_message_id')->nullable()->index();
            $table->timestamp('handled_at')->nullable();
        });
        // Parcours par identifiant : la condition « uid vide » rétrécit l'ensemble au fil des mises à jour.
        DB::table('booking_notifications')->whereNull('uid')->lazyById()->each(
            fn ($n) => DB::table('booking_notifications')->where('id', $n->id)->update(['uid' => (string) Str::uuid()])
        );
    }

    public function down(): void
    {
        Schema::table('booking_notifications', function (Blueprint $table) {
            $table->dropUnique(['uid']);
            $table->dropIndex(['provider_message_id']);
            $table->dropColumn(['uid', 'provider_message_id', 'handled_at']);
        });
    }
};
