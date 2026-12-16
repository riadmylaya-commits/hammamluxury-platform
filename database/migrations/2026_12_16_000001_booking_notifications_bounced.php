<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_notifications', function (Blueprint $table) {
            $table->timestamp('bounced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('booking_notifications', function (Blueprint $table) {
            $table->dropColumn('bounced_at');
        });
    }
};
