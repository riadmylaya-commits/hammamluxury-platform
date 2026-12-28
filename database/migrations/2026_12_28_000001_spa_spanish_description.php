<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Présentation de l'établissement en espagnol ; à défaut, repli sur le français (Translatable). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spas', fn (Blueprint $table) => $table->text('description_es')->nullable()->after('description_en'));
    }

    public function down(): void
    {
        Schema::table('spas', fn (Blueprint $table) => $table->dropColumn('description_es'));
    }
};
