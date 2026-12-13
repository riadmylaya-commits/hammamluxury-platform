<?php

namespace Tests\Engine;

use App\Support\DocumentLogo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Markdown;
use Tests\TestCase;

/** Logo officiel : chaque emplacement garde le nom en toutes lettres tant que le fichier n'est pas déposé, puis l'affiche sans autre modification. */
class BrandLogoTest extends TestCase
{
    use RefreshDatabase;

    private array $created = [];

    protected function tearDown(): void
    {
        foreach ($this->created as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function drop(string $path, string $bytes): void
    {
        $file = public_path($path);
        $this->assertFileDoesNotExist($file);
        file_put_contents($file, $bytes);
        $this->created[] = $file;
    }

    public function test_without_files_every_place_keeps_the_written_name(): void
    {
        $this->assertNull(DocumentLogo::screen());
        $this->assertNull(DocumentLogo::dataUri());
        $this->get('/fr')->assertOk()->assertDontSee('logo-hammamluxury', false)->assertDontSee('rel="icon"', false);
        $this->get('/partenaire/login')->assertOk()->assertDontSee('logo-hammamluxury', false);
    }

    public function test_dropped_files_appear_on_the_site_the_panels_and_the_documents(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"/>';
        $this->drop(DocumentLogo::SVG, $svg);
        $this->drop(DocumentLogo::SVG_DARK, $svg);
        $this->drop(DocumentLogo::FAVICON, $svg);
        $this->drop(DocumentLogo::PATH, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));

        $this->assertStringContainsString('logo-hammamluxury.svg', DocumentLogo::screen());
        $this->assertStringContainsString('logo-hammamluxury-dark.svg', DocumentLogo::screen(dark: true));
        $this->assertStringStartsWith('data:image/png;base64,', DocumentLogo::dataUri());
        $this->get('/fr')->assertOk()->assertSee('img/logo-hammamluxury', false)->assertSee('img/favicon.svg', false);
        $this->get('/partenaire/login')->assertOk()->assertSee('logo-hammamluxury.svg', false)->assertSee('logo-hammamluxury-dark.svg', false)->assertSee('img/favicon.svg', false);
        $this->get('/admin/login')->assertOk()->assertSee('logo-hammamluxury.svg', false);
        $mail = app(Markdown::class)->render('emails.contact', ['name' => 'Test', 'email' => 'test@example.test', 'body' => 'x', 'topic' => 'x', 'lang' => 'fr', 'ip' => null])->toHtml();
        $this->assertStringContainsString('logo-hammamluxury.png', $mail);
    }
}
