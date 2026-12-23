<?php

namespace Tests\Engine;

use App\Domain\Catalogue\CatalogueSpanish;

class CatalogueSpanishTest extends BookingFlowTestCase
{
    public function test_empty_spanish_fields_are_filled_from_the_dictionary_and_existing_translations_are_kept(): void
    {
        $this->h->update(['name_fr' => 'Hammam  traditionnel', 'description_fr' => 'Massage relaxant d\'une heure.', 'name_es' => null, 'description_es' => 'Texto del establecimiento']);
        $step = $this->h->steps()->first();
        $step->forceFill(['label' => 'Massage à l’huile d’argan'])->saveQuietly();

        $dry = CatalogueSpanish::fill($this->spa->id, dryRun: true);
        $this->assertNull($this->h->fresh()->name_es, 'Essai à blanc : rien n’est écrit');
        $this->assertGreaterThanOrEqual(2, $dry['filled']);

        $this->artisan('hl:translate-catalogue', ['--spa' => $this->spa->id])->assertSuccessful();

        $t = $this->h->fresh();
        $this->assertSame('Hammam tradicional', $t->name_es);
        $this->assertSame('Texto del establecimiento', $t->description_es, 'Une traduction saisie n’est jamais remplacée');
        $this->assertSame('Masaje con aceite de argán', $step->fresh()->label_es);
        $this->assertSame(0, CatalogueSpanish::fill($this->spa->id)['filled'], 'Rejouable sans effet');

        app()->setLocale('es');
        $this->assertSame('Hammam tradicional', $t->tr('name'));
        $this->assertSame('Masaje con aceite de argán', $step->fresh()->displayLabel());
        // Étape sans intitulé : le nom du type d'espace s'affiche, lui aussi en espagnol.
        $type = $step->resourceType;
        $type->forceFill(['name_fr' => 'Salle de soin', 'name_en' => 'Treatment room', 'name_es' => null])->saveQuietly();
        $step->fresh()->forceFill(['label' => null, 'label_en' => null, 'label_es' => null])->saveQuietly();
        CatalogueSpanish::fill($this->spa->id);
        $this->assertSame('Sala de tratamiento', $type->fresh()->name_es);
        $this->assertSame('Sala de tratamiento', $step->fresh()->displayLabel());
        app()->setLocale('en');
        $this->assertSame($t->name_en, $t->tr('name'));
    }

    public function test_a_treatment_without_spanish_text_falls_back_to_french_and_unknown_texts_are_reported(): void
    {
        $this->h->update(['name_fr' => 'Soin inconnu du dictionnaire', 'name_es' => null]);

        $result = CatalogueSpanish::fill($this->spa->id);

        $this->assertContains('Soin inconnu du dictionnaire', $result['missing']);
        app()->setLocale('es');
        $this->assertSame('Soin inconnu du dictionnaire', $this->h->fresh()->tr('name'));
    }
}
