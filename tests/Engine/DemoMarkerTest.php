<?php

namespace Tests\Engine;

use App\Console\Commands\DemoGuard;
use App\Domain\Booking\BookingException;
use App\Domain\Booking\BookingService;
use App\Domain\Catalogue\CatalogueService;
use App\Models\BookingEvent;
use Illuminate\Support\Facades\URL;

/** Marqueur technique `is_demo` : fiche fictive signalée partout, jamais publiée ni affichée en production. */
class DemoMarkerTest extends EngineTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('fr');
        $this->spa();
    }

    protected function tearDown(): void
    {
        app()->detectEnvironment(fn () => 'testing');
        parent::tearDown();
    }

    public function test_marked_listing_is_labelled_on_home_search_and_listing_pages(): void
    {
        $this->spa->update(['rating' => 4.5, 'reviews_count' => 3]);
        $this->get('/fr/recherche')->assertOk()->assertDontSee('Fiche de démonstration');

        $this->spa->update(['is_demo' => true]);
        foreach (['/fr', '/fr/recherche', '/fr/spa/'.$this->spa->slug] as $url) {
            $this->get($url)->assertOk()->assertSee('Fiche de démonstration')->assertSee('3 avis fictifs');
        }
    }

    public function test_simulated_sending_is_not_reported_as_sent_in_the_history(): void
    {
        $this->assertSame('E-mails envoyés (demande)', (new BookingEvent(['type' => 'notified:created']))->label());
        $this->assertSame(
            'E-mails non expédiés (envoi coupé sur cet environnement) — e-mails envoyés (confirmation)',
            (new BookingEvent(['type' => 'notified:confirmed', 'payload' => ['simulated' => true]]))->label()
        );
    }

    public function test_faq_and_privacy_match_the_functions_in_service(): void
    {
        URL::defaults(['locale' => 'fr']);
        foreach (['fr', 'en', 'es'] as $l) {
            $faq = view("pages.$l.faq")->render();
            $privacy = view("pages.$l.privacy")->render();
            foreach (['se rémunère par une commission', 'earns a commission', 'se remunera con una comisión', 'suivre, modifier ou annuler', 'seguir, modificar o cancelar'] as $old) {
                $this->assertStringNotContainsString($old, $faq);
            }
            foreach (['de rappel', 'reminder', 'recordatorio'] as $old) {
                $this->assertStringNotContainsString($old, $privacy);
            }
        }
        $this->get('/fr/faq')->assertOk()->assertSee('aucune commission n’est facturée aux établissements');
    }

    public function test_demo_reviews_are_announced_once_without_verified_badge(): void
    {
        $this->spa->update(['is_demo' => true, 'rating' => 4.5, 'reviews_count' => 3]);
        $html = $this->get('/fr/spa/'.$this->spa->slug)->assertOk()->assertDontSee('Avis vérifié')->assertDontSee('avis fictifs de démonstration')->getContent();
        $this->assertStringContainsString('3 avis fictifs', $html);
    }

    public function test_marked_listing_is_hidden_and_cannot_be_published_in_production(): void
    {
        $this->spa->update(['is_demo' => true]);
        $this->assertContains('Établissement de démonstration : '.$this->spa->slug, DemoGuard::findings());
        $this->assertTrue(app(CatalogueService::class)->bookableSpas()->whereKey($this->spa->id)->exists());

        app()->detectEnvironment(fn () => 'production');
        $this->assertFalse(app(CatalogueService::class)->bookableSpas()->whereKey($this->spa->id)->exists());
        $this->artisan('hl:demo-guard')->assertFailed();
        $this->assertFalse($this->spa->refresh()->isPublished());
        try {
            app(BookingService::class)->assertBookable($this->spa);
            $this->fail('Une fiche fictive ne doit pas être réservable en production');
        } catch (BookingException $e) {
            $this->assertSame(404, $e->status);
        }

        $this->expectException(\LogicException::class);
        $this->spa->update(['status' => 'published', 'name' => 'Autre nom']);
    }
}
