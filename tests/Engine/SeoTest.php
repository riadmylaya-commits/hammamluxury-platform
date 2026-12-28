<?php

namespace Tests\Engine;

use App\Domain\Catalogue\CatalogueService;
use App\Domain\Partner\OwnerAssignmentService;
use App\Models\City;
use App\Models\User;
use App\Support\Seo;

/** Référencement : adresse canonique et langues de chaque page, titre et description propres à la fiche, plan du site sans fiche fictive, brouillon ni page privée. */
class SeoTest extends EngineTestCase
{
    public function test_each_page_declares_its_own_address_and_its_three_languages(): void
    {
        $spa = $this->spa();
        foreach (['', '/recherche', '/spa/'.$spa->slug, '/faq', '/contact'] as $path) {
            foreach (config('hl.locales') as $locale) {
                $html = $this->get('/'.$locale.$path.($path === '/recherche' ? '?q=Marrakech' : ''))->assertOk()->getContent();
                $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.$locale.$path).'">', $html);
                foreach (config('hl.locales') as $other) {
                    $this->assertStringContainsString('<link rel="alternate" hreflang="'.$other.'" href="'.url('/'.$other.$path).'">', $html);
                }
                $this->assertStringContainsString('hreflang="x-default" href="'.url('/fr'.$path).'"', $html);
                $this->assertStringNotContainsString('hreflang="ar"', $html);
            }
        }
    }

    public function test_spa_page_has_its_own_title_and_description(): void
    {
        $spa = $this->spa();
        $spa->update(['area' => 'Médina', 'description_fr' => "Hammam traditionnel au cœur de la médina.\nMassages à l’huile d’argan.", 'description_en' => 'Traditional hammam in the heart of the medina.']);

        $fr = $this->get('/fr/spa/'.$spa->slug)->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<title>'.preg_quote(e($spa->name), '#').' · [^<]+ · Médina, '.preg_quote(e($spa->city), '#').' · #u', $fr);
        $this->assertStringContainsString('<meta name="description" content="'.e('Hammam traditionnel au cœur de la médina. Massages à l’huile d’argan.').'">', $fr);
        $this->get('/en/spa/'.$spa->slug)->assertSee('<meta name="description" content="Traditional hammam in the heart of the medina.">', false);

        // Espagnol : repli sur le français tant que la présentation espagnole n'est pas saisie, puis texte espagnol sur la fiche et dans la description.
        $card = fn (string $locale) => (function () use ($spa, $locale) {
            app()->setLocale($locale);

            return app(CatalogueService::class)->spaCard($spa->fresh());
        })();
        $this->assertSame('Hammam traditionnel au cœur de la médina. Massages à l’huile d’argan.', Seo::spaDescription($card('es')));
        $spa->update(['description_es' => "Hammam tradicional en el corazón de la medina.\nMasajes con aceite de argán."]);
        $this->assertSame("Hammam tradicional en el corazón de la medina.\nMasajes con aceite de argán.", $card('es')['description']);
        $this->assertSame('Hammam tradicional en el corazón de la medina. Masajes con aceite de argán.', Seo::spaDescription($card('es')));
        $this->assertStringContainsString('Hammam traditionnel', $card('fr')['description']);
        $this->assertSame('Traditional hammam in the heart of the medina.', $card('en')['description']);
        app()->setLocale('fr');

        $spa->update(['description_fr' => null, 'description_en' => null, 'description_es' => null]);
        $this->get('/fr/spa/'.$spa->slug)->assertSee('<meta name="description" content="'.e($spa->name), false)->assertDontSee('<meta name="description" content="'.e(__('ui.hero_sub', [], 'fr')).'">', false);
    }

    public function test_demo_draft_and_private_pages_are_never_indexable(): void
    {
        $spa = $this->spa();
        $this->get('/fr/spa/'.$spa->slug)->assertOk()->assertHeaderMissing('X-Robots-Tag')->assertDontSee('name="robots"', false);

        $spa->update(['is_demo' => true]);
        foreach (['/fr/spa/'.$spa->slug, '/en/spa/'.$spa->slug.'/reserver'] as $url) {
            $this->get($url)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
                ->assertSee('<meta name="robots" content="noindex, nofollow">', false)->assertDontSee('rel="canonical"', false);
        }
        config(['hl.noindex' => false]);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee($spa->slug, false);

        $this->get('/fr/retrouver-ma-reservation')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)->assertDontSee('rel="canonical"', false);

        $admin = User::factory()->create(['role' => 'admin']);
        $draft = app(OwnerAssignmentService::class)->createSpa($admin, ['name' => 'Fiche brouillon', 'category' => 'hammam', 'city_id' => City::first()->id]);
        $this->get('/fr/spa/'.$draft->slug)->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee($draft->slug, false);
    }

    public function test_sitemap_lists_public_pages_in_each_language(): void
    {
        $spa = $this->spa();
        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        $doc = simplexml_load_string($xml);
        $this->assertNotFalse($doc);
        $locs = [];
        foreach ($doc->url as $u) {
            $locs[] = (string) $u->loc;
        }

        foreach (config('hl.locales') as $l) {
            foreach (['', '/recherche', '/spa/'.$spa->slug, '/cgu', '/confidentialite', '/faq', '/mentions-legales', '/contact'] as $path) {
                $this->assertContains(url('/'.$l.$path), $locs);
            }
        }
        $this->assertCount(count(array_unique($locs)), $locs);
        $this->assertSame(count($locs) * count(config('hl.locales')), substr_count($xml, '<xhtml:link rel="alternate"'));
        foreach (['/ar', 'reservation', 'reserver', 'partenaire', 'admin', 'avis'] as $private) {
            $this->assertStringNotContainsString($private, $xml);
        }
    }

    public function test_sitemap_is_absent_where_nothing_may_be_indexed(): void
    {
        config(['hl.noindex' => true]);
        $this->get('/sitemap.xml')->assertNotFound();
    }
}
