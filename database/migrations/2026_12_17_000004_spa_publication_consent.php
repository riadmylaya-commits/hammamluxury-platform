<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Une fiche ne peut être publiée qu'avec l'accord écrit de l'établissement et des droits vérifiés sur ses photographies.
 * Sans ces deux dates, elle reste un brouillon privé. Le contrôle s'applique à toute nouvelle publication ;
 * une fiche déjà publiée garde son statut et apparaît « à régulariser » dans la liste des contrôles.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spas', function (Blueprint $table) {
            $table->date('written_agreement_at')->nullable()->after('info_verified_at');
            $table->string('written_agreement_ref', 190)->nullable()->after('written_agreement_at');
            $table->date('photo_rights_verified_at')->nullable()->after('written_agreement_ref');
        });
    }

    public function down(): void
    {
        Schema::table('spas', function (Blueprint $table) {
            $table->dropColumn(['written_agreement_at', 'written_agreement_ref', 'photo_rights_verified_at']);
        });
    }
};
