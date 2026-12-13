<?php

namespace Tests\Engine;

use App\Support\DocumentLogo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Markdown;
use Tests\TestCase;

/** Logo officiel (H sous une arche marocaine) : fichiers livrés dans `public/img/` et affichés à chaque emplacement. */
class BrandLogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_official_files_are_delivered(): void
    {
        foreach ([DocumentLogo::PATH, DocumentLogo::SVG, DocumentLogo::SVG_DARK, DocumentLogo::FAVICON, DocumentLogo::TOUCH_ICON, DocumentLogo::SHARE, 'favicon.ico'] as $path) {
            $this->assertFileExists(public_path($path));
        }
        $this->assertSame([1200, 630], array_slice(getimagesize(public_path(DocumentLogo::SHARE)), 0, 2));
        // Le nom est tracé : aucune police à installer, aucune ressource externe.
        $this->assertStringNotContainsString('<text', file_get_contents(public_path(DocumentLogo::SVG)));
        $this->assertStringNotContainsString('http://fonts', file_get_contents(public_path(DocumentLogo::SVG)));
    }

    public function test_the_logo_appears_on_the_site_the_panels_the_mails_and_the_documents(): void
    {
        $this->assertStringContainsString('logo-hammamluxury.svg', DocumentLogo::screen());
        $this->assertStringContainsString('logo-hammamluxury-dark.svg', DocumentLogo::screen(dark: true));
        $this->assertStringStartsWith('data:image/png;base64,', DocumentLogo::dataUri());
        $this->get('/fr')->assertOk()->assertSee('img/logo-hammamluxury', false)->assertSee('img/favicon.svg', false)
            ->assertSee('img/apple-touch-icon.png', false)->assertSee('og:image', false)->assertSee('img/partage-hammamluxury.png', false);
        $this->get('/partenaire/login')->assertOk()->assertSee('logo-hammamluxury.svg', false)->assertSee('logo-hammamluxury-dark.svg', false)->assertSee('img/favicon.svg', false);
        $this->get('/admin/login')->assertOk()->assertSee('logo-hammamluxury.svg', false);
        $mail = app(Markdown::class)->render('emails.contact', ['name' => 'Test', 'email' => 'test@example.test', 'body' => 'x', 'topic' => 'x', 'lang' => 'fr', 'ip' => null])->toHtml();
        $this->assertStringContainsString('logo-hammamluxury.png', $mail);
        $this->assertStringContainsString('data:image/png;base64,', view('pdf.partials.issuer', ['issuer' => ['company_name' => 'Jaune et Vert SARL AU']])->render());
    }
}
