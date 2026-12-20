<?php

namespace Tests\Engine;

use App\Domain\Billing\BillingSettings;
use App\Domain\Billing\InvoiceSpecimenPdf;
use App\Filament\Admin\Pages\BillingSettingsPage;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\LedgerEntry;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Spécimen PDF : présentation seule, sans TVA, sans facture/paiement/écriture, facturation toujours désactivée. */
class BillingSpecimenTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_downloads_a_specimen_without_any_financial_side_effect(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret-test', 'role' => 'admin', 'email_verified_at' => now()]);
        $settings = app(BillingSettings::class);
        $this->assertFalse($settings->enabled());

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::actingAs($admin)->test(BillingSettingsPage::class)
            ->assertActionExists('specimen')
            ->callAction('specimen')
            ->assertFileDownloaded('specimen-facture-commission-hammamluxury.pdf');

        $this->assertSame([0, 0, 0], [Invoice::count(), InvoicePayment::count(), LedgerEntry::count()]);
        $this->assertFalse(app(BillingSettings::class)->enabled());
    }

    public function test_specimen_shows_the_mention_and_no_vat_line(): void
    {
        app()->setLocale('fr');
        $html = app(InvoiceSpecimenPdf::class)->html();

        $this->assertStringContainsString('SPÉCIMEN – NON VALABLE COMME FACTURE', $html);
        $this->assertStringContainsString('HammamLuxury', strip_tags($html));
        $this->assertStringContainsString('Commission HammamLuxury (15 %)', $html);
        $this->assertStringContainsString('Total des commissions à payer', $html);
        $this->assertStringContainsString("2\u{00A0}760,00 MAD", $html);
        $this->assertStringContainsString("18\u{00A0}400,00 MAD", $html);
        foreach (['TVA (', 'Total HT', 'Total TTC', __('billing.vat_none')] as $vatLine) {
            $this->assertStringNotContainsString($vatLine, strip_tags($html), 'aucune ligne de TVA sur le spécimen');
        }
        $this->assertStringNotContainsString('HL-', $html);

        $pdf = app(InvoiceSpecimenPdf::class)->render();
        $this->assertStringStartsWith('%PDF', $pdf);
    }

    public function test_partner_cannot_open_the_admin_billing_settings_page(): void
    {
        $partner = User::create(['first_name' => 'Nadia', 'last_name' => 'Benali', 'email' => 'nadia@example.test', 'password' => 'secret-test', 'role' => 'partner', 'email_verified_at' => now()]);
        $this->actingAs($partner)->get(BillingSettingsPage::getUrl(panel: 'admin'))->assertForbidden();
    }

    public function test_unofficial_documents_are_composed_right_to_left_in_arabic(): void
    {
        config(['hl.offered_locales' => ['fr', 'en', 'es', 'ar']]); // arabe suspendu : rétabli ici pour garder son rendu sous contrôle en vue d'une réactivation
        app()->setLocale('ar');
        $specimen = app(InvoiceSpecimenPdf::class);
        $html = $specimen->html();
        $this->assertStringContainsString('<body dir="rtl">', $html);
        $this->assertStringContainsString(__('billing.specimen_total_due'), $html);
        $this->assertStringContainsString("<span dir=\"ltr\">2\u{00A0}760,00 MAD</span>", $html);
        $bytes = $specimen->render();
        $this->assertStringStartsWith('%PDF', $bytes);
        $this->assertStringContainsString('Almarai', $bytes, 'Police arabe incorporée');
        $this->assertStringContainsString('<img src="data:image/png;base64,', $html, 'Logo officiel');

        // Texte copiable : la table de correspondance générique de mPDF est remplacée, le lam-alif renvoie à ses deux lettres, le fichier reste cohérent.
        preg_match_all('/stream\n(.*?)\nendstream/s', $bytes, $streams);
        $maps = array_filter(array_map(fn ($raw) => str_contains($raw, 'begincmap') ? $raw : (string) @gzuncompress($raw), $streams[1]), fn ($text) => str_contains($text, 'begincmap'));
        $this->assertNotEmpty($maps);
        foreach ($maps as $map) {
            $this->assertStringNotContainsString('<0000> <FFFF> <0000>', $map);
            $this->assertStringContainsString('<FEFB> <06270644>', $map);
        }
        preg_match('/startxref\n(\d+)/', $bytes, $start);
        $this->assertSame('xref', substr($bytes, (int) $start[1], 4));
        preg_match_all('/^(\d{10}) 00000 n/m', $bytes, $offsets);
        foreach ($offsets[1] as $offset) {
            $this->assertMatchesRegularExpression('/^\d+ 0 obj/', substr($bytes, (int) $offset, 12));
        }
        app()->setLocale('es');
        $this->assertStringNotContainsString('dir="rtl"', $specimen->html());
        $this->assertStringStartsWith('%PDF', $specimen->render());
    }
}
