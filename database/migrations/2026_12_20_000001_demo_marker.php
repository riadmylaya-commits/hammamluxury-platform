<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Marqueur technique des données fictives : `is_demo` sur les fiches et les comptes.
 * Il ne dépend ni du nom, ni de l'adresse, ni des photographies : une fiche marquée ne peut être ni publiée ni affichée en production.
 * Reprise : fiches du DemoSeeder (photographies d'illustration, adresse ou propriétaire en `.test`) et comptes en `.test` / `example.*`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spas', fn (Blueprint $t) => $t->boolean('is_demo')->default(false)->index());
        Schema::table('users', fn (Blueprint $t) => $t->boolean('is_demo')->default(false)->index());

        DB::table('users')->where(fn ($q) => $q->where('email', 'like', '%.test')->orWhere('email', 'like', '%@example.com'))->update(['is_demo' => true]);
        $demoPartners = DB::table('partners')->whereIn('user_id', DB::table('users')->where('is_demo', true)->pluck('id'))->pluck('id');
        DB::table('spas')->where(fn ($q) => $q->where('email', 'like', '%.test')
            ->orWhereIn('partner_id', $demoPartners)
            ->orWhereIn('id', DB::table('spa_photos')->where('path', 'like', 'spas/demo/%')->pluck('spa_id')))
            ->update(['is_demo' => true]);
    }

    public function down(): void
    {
        Schema::table('spas', fn (Blueprint $t) => $t->dropColumn('is_demo'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_demo'));
    }
};
