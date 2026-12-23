<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Nom espagnol des types d'espace (« Salle de soin »), affiché à défaut d'intitulé d'étape ; repli sur le français (Translatable). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resource_types', fn (Blueprint $table) => $table->string('name_es', 190)->nullable()->after('name_en'));
    }

    public function down(): void
    {
        Schema::table('resource_types', fn (Blueprint $table) => $table->dropColumn('name_es'));
    }
};
