<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Remboursements partiels déclarés (le client est remboursé par l'établissement, hors plateforme) : journal en ajout seul + cumul sur la réservation. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 10, 2); // négatif = annulation d'une saisie erronée
            $table->string('currency', 3);
            $table->string('reason', 500);
            $table->string('actor', 20);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reverses_id')->nullable()->unique()->constrained('booking_refunds')->restrictOnDelete();
            $table->string('idempotency_key', 120)->unique();
            $table->timestamps();
            $table->index(['booking_id', 'created_at']);
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('refunded_amount', 10, 2)->default(0)->after('payment_status');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('refunded_amount'));
        Schema::dropIfExists('booking_refunds');
    }
};
