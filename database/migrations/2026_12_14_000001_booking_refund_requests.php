<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Demandes de remboursement déclarées par le partenaire : sans effet sur la commission tant que l'administration ne les a pas acceptées. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_refund_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('spa_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3);
            $table->string('reason', 500);
            $table->string('evidence_path');
            $table->string('status', 20)->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_note', 1000)->nullable();
            $table->foreignId('refund_id')->nullable()->unique()->constrained('booking_refunds')->restrictOnDelete();
            $table->string('idempotency_key', 120)->unique();
            $table->timestamps();
            $table->index(['booking_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_refund_requests');
    }
};
