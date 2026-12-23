<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Intitulés, descriptions et conditions des prestations en espagnol ; à défaut, repli sur le français (Translatable). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('treatments', function (Blueprint $table) {
            $table->string('name_es', 190)->nullable()->after('name_en');
            $table->text('description_es')->nullable()->after('description_en');
            $table->text('conditions_es')->nullable()->after('conditions_en');
        });
        Schema::table('extras', fn (Blueprint $table) => $table->string('name_es', 190)->nullable()->after('name_en'));
        Schema::table('treatment_steps', fn (Blueprint $table) => $table->string('label_es', 190)->nullable()->after('label_en'));
    }

    public function down(): void
    {
        Schema::table('treatments', fn (Blueprint $table) => $table->dropColumn(['name_es', 'description_es', 'conditions_es']));
        Schema::table('extras', fn (Blueprint $table) => $table->dropColumn('name_es'));
        Schema::table('treatment_steps', fn (Blueprint $table) => $table->dropColumn('label_es'));
    }
};
