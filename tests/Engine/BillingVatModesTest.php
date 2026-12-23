<?php

namespace Tests\Engine;

use App\Domain\Billing\BillingGate;
use App\Domain\Billing\BillingSettings;
use App\Domain\Billing\CommissionCalculator;
use App\Domain\Billing\CreditNoteService;
use App\Domain\Billing\InvoiceDrafter;
use App\Domain\Billing\InvoiceIssuer;
use App\Domain\Billing\PaymentRecorder;
use App\Filament\Admin\Pages\PartnerCreditsPage;
use App\Filament\Partner\Pages\Invoices;
use App\Jobs\GenerateCreditNotePdf;
use App\Jobs\GenerateInvoicePdf;
use App\Jobs\GenerateReceiptPdf;
use App\Models\Booking;
use App\Models\LedgerEntry;
use App\Models\Partner;
use App\Models\PartnerCredit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;

/** Régimes de TVA (aucune, HT + TVA, TVA incluse) : montants HT / TVA / TTC cohérents sur la facture, l'avoir et le crédit partenaire. */
class BillingVatModesTest extends BookingFlowTestCase
{
    private User $admin;

    private string $period;

    private CarbonImmutable $periodStart;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['hl.alert_email' => 'alerts@example.test']);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret-test', 'role' => 'admin', 'email_verified_at' => now()]);
        $this->periodStart = CarbonImmutable::parse($this->day, config('hl.timezone'))->startOfMonth();
        $this->period = $this->periodStart->format('Y-m');
        $this->actingAs($this->admin);
        app(BillingSettings::class)->set('start_period', CarbonImmutable::now()->subMonthNoOverflow()->format('Y-m'));
        auth()->logout();
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    /** @return array<string, array{0: string, 1: ?float}> */
    public static function vatModes(): array
    {
        return ['aucune TVA' => ['none', null], 'HT + TVA 20 %' => ['ht_plus_vat', 20.0], 'TVA incluse 20 %' => ['ttc_included', 20.0]];
    }

    public function test_totals_split_a_tax_inclusive_amount_into_net_and_vat(): void
    {
        $this->actingAs($this->admin);
        $s = app(BillingSettings::class);
        // InvoiceDrafter lit les réglages via sa propre instance (cache par requête) : on le ré-instancie après chaque changement de régime.
        $totals = fn (float $amount) => $this->pick(app(InvoiceDrafter::class)->totals($amount));

        $s->set('vat_mode', 'none');
        $this->assertSame(['subtotal_ht' => 300.0, 'vat_amount' => 0.0, 'total_ttc' => 300.0], $totals(300));

        $s->set('vat_mode', 'ht_plus_vat');
        $s->set('vat_rate', 20);
        $this->assertSame(['subtotal_ht' => 300.0, 'vat_amount' => 60.0, 'total_ttc' => 360.0], $totals(300));

        $s->set('vat_mode', 'ttc_included');
        $this->assertSame(['subtotal_ht' => 250.0, 'vat_amount' => 50.0, 'total_ttc' => 300.0], $totals(300));
        $this->assertSame(['subtotal_ht' => 124.99, 'vat_amount' => 25.0, 'total_ttc' => 149.99], $totals(149.99));
    }

    #[DataProvider('vatModes')]
    public function test_invoice_credit_note_and_partner_credit_share_consistent_amounts(string $mode, ?float $rate): void
    {
        $booking = $this->completed();
        $this->unlock($mode, $rate);
        $this->travelTo($this->periodStart->addMonth()->day(6)->setTime(10, 0)->toMutable());
        Queue::fake([GenerateInvoicePdf::class, GenerateReceiptPdf::class, GenerateCreditNotePdf::class]);

        $commission = (float) LedgerEntry::where('booking_id', $booking->id)->sum('amount');
        $this->assertGreaterThan(0, $commission);
        $expected = $this->expected($commission, $mode, $rate);

        $invoice = app(InvoiceIssuer::class)->issue(app(InvoiceDrafter::class)->draft($this->partner(), $this->period), $this->admin);
        $this->assertSame($mode, $invoice->vat_mode);
        $this->assertAmounts($expected, $invoice->subtotal_ht, $invoice->vat_amount, $invoice->total_ttc, 'facture');
        $this->assertEqualsWithDelta($invoice->subtotal_ht + $invoice->vat_amount, $invoice->total_ttc, 0.011, 'facture : HT + TVA = TTC');
        $this->assertEqualsWithDelta($invoice->total_ttc, $invoice->balance, 0.001);

        app(PaymentRecorder::class)->record($invoice, $this->admin, ['amount' => (float) $invoice->total_ttc, 'paid_on' => CarbonImmutable::now(config('hl.timezone'))->toDateString(),
            'method' => 'bank_transfer', 'idempotency_key' => (string) Str::uuid()]);
        $this->assertSame('paid', $invoice->fresh()->status);

        $this->bookings->setPaymentStatus($booking->fresh(), 'admin', 'refunded');
        $this->artisan('hl:billing-mark-legacy', ['--apply' => true])->assertSuccessful();
        $entry = LedgerEntry::where('booking_id', $booking->id)->orderByDesc('id')->first();
        $this->assertSame('commission_reversal', $entry->type);
        $this->assertEqualsWithDelta(-$commission, (float) $entry->amount, 0.001);

        $service = app(CreditNoteService::class);
        $note = $service->issue($service->draft($invoice, $this->admin, [$entry->id], 'Prestation remboursée'), $this->admin);
        $this->assertSame($mode, $note->vat_mode);
        $this->assertAmounts($expected, $note->subtotal_ht, $note->vat_amount, $note->total_ttc, 'avoir');
        $this->assertEqualsWithDelta($note->subtotal_ht + $note->vat_amount, $note->total_ttc, 0.011, 'avoir : HT + TVA = TTC');
        $this->assertEqualsWithDelta($invoice->total_ttc, $note->total_ttc, 0.001, 'un avoir total rembourse exactement le TTC facturé');

        $invoice->refresh();
        $this->assertEqualsWithDelta($note->total_ttc, $invoice->credited_amount, 0.001);
        $this->assertSame(0.0, (float) $invoice->balance);
        $credit = PartnerCredit::where('credit_note_id', $note->id)->firstOrFail();
        $this->assertSame(PartnerCredit::STATUS_OPEN, $credit->status);
        $this->assertEqualsWithDelta($note->total_ttc, $credit->amount, 0.001, 'le crédit partenaire porte le TTC de l’avoir');

        $reversal = $service->reverse($note, $this->admin, 'Annulation de test');
        $this->assertAmounts(array_map(fn (float $v) => -$v, $expected), $reversal->subtotal_ht, $reversal->vat_amount, $reversal->total_ttc, 'avoir inverse');

        $credit->refresh();
        $this->assertSame(PartnerCredit::STATUS_REVERSED, $credit->status);
        $this->assertSame(0.0, $credit->remaining(), 'un crédit annulé par avoir inverse n’a plus aucun reste disponible');
        $this->assertCount(0, PartnerCredit::open()->get());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->admin);
        Livewire::test(PartnerCreditsPage::class)->assertOk()->tap(fn ($page) => $this->assertReversedCreditShowsNothingAvailable($page->html()));
        auth()->logout();
        $this->actingAs($this->partner()->user);
        Filament::setCurrentPanel(Filament::getPanel('partner'));
        Filament::setTenant($this->spa, true);
        Livewire::test(Invoices::class)->assertOk()->call('select', $invoice->id)->tap(fn ($page) => $this->assertReversedCreditShowsNothingAvailable($page->html()));
    }

    /** Toute ligne mentionnant le crédit annulé affiche un reste à 0,00 et aucune mise en valeur « disponible ». */
    public static function ownerExamples(): array
    {
        // [taux, commission HT, TVA 20 %, TTC] pour 2 000 MAD payés directement à l'établissement, puis après un remboursement validé de 600 MAD.
        return ['standard 15 %' => [15.0, [300.0, 60.0, 360.0], [210.0, 42.0, 252.0]], 'lancement 10 %' => [10.0, [200.0, 40.0, 240.0], [140.0, 28.0, 168.0]]];
    }

    #[DataProvider('ownerExamples')]
    public function test_commission_is_a_percentage_excl_tax_and_vat_applies_to_the_commission_only(float $pct, array $full, array $afterRefund): void
    {
        $this->m->update(['price_solo' => 2000]);
        $this->spa->partner->update(['commission_pct' => $pct]);
        $this->reload();
        $booking = $this->completed();
        $this->assertSame([2000.0, $pct, $full[0]], [(float) $booking->total, (float) $booking->commission_pct, $booking->commissionDue()]);
        $this->assertSame(2000.0 - $full[0], $booking->netDue(), 'net établissement = montant encaissé sur place − commission HT');

        $this->unlock('ht_plus_vat', 20.0);
        $this->travelTo($this->periodStart->addMonth()->day(6)->setTime(10, 0)->toMutable());
        Queue::fake([GenerateInvoicePdf::class, GenerateReceiptPdf::class, GenerateCreditNotePdf::class]);
        $invoice = app(InvoiceIssuer::class)->issue(app(InvoiceDrafter::class)->draft($this->partner(), $this->period), $this->admin);
        $this->assertSame($full, [(float) $invoice->subtotal_ht, (float) $invoice->vat_amount, (float) $invoice->total_ttc]);
        $this->assertSame(2000.0, (float) $invoice->lines->first()->base_amount);

        // Remboursement validé de 600 MAD après facturation : la facture reste identique, la différence part en avoir.
        $this->bookings->recordPartialRefund($booking, 'admin', 600, 'Soin écourté', 'exemple');
        $this->assertSame($afterRefund[0], $booking->fresh()->commissionDue());
        $this->assertSame($full[2], (float) $invoice->fresh()->total_ttc);
        $pending = app(CreditNoteService::class)->pendingCorrections();
        $this->assertSame(round($afterRefund[0] - $full[0], 2), $pending[0]['entry']->amount);
    }

    /** @return array<string, array{0: float, 1: string, 2: array{0: float, 1: float, 2: float}}> */
    public static function rateAndModeExamples(): array
    {
        // [taux, régime, [HT, TVA 20 %, TTC]] pour 2 000 MAD payés directement à l'établissement.
        return [
            'standard 15 %, HT + TVA' => [15.0, 'ht_plus_vat', [300.0, 60.0, 360.0]],
            'standard 15 %, TVA incluse' => [15.0, 'ttc_included', [250.0, 50.0, 300.0]],
            'lancement 10 %, HT + TVA' => [10.0, 'ht_plus_vat', [200.0, 40.0, 240.0]],
            'lancement 10 %, TVA incluse' => [10.0, 'ttc_included', [166.67, 33.33, 200.0]],
        ];
    }

    #[DataProvider('rateAndModeExamples')]
    public function test_both_vat_models_at_promotional_and_standard_rates(float $pct, string $mode, array $expected): void
    {
        $this->m->update(['price_solo' => 2000]);
        $this->spa->partner->update(['commission_pct' => $pct]);
        $this->reload();
        $this->completed();
        $this->unlock($mode, 20.0);
        $this->travelTo($this->periodStart->addMonth()->day(6)->setTime(10, 0)->toMutable());
        Queue::fake([GenerateInvoicePdf::class, GenerateReceiptPdf::class, GenerateCreditNotePdf::class]);
        $invoice = app(InvoiceIssuer::class)->issue(app(InvoiceDrafter::class)->draft($this->partner(), $this->period), $this->admin);
        $this->assertSame($expected, [(float) $invoice->subtotal_ht, (float) $invoice->vat_amount, (float) $invoice->total_ttc]);
        $this->assertSame([false, 'pending_validation', null], [config('hl.billing.enabled'), config('hl.billing.vat_mode'), config('hl.billing.vat_rate')], 'réglages par défaut : rien d’activé');
    }

    public function test_one_calculator_gives_the_three_rates_with_twenty_percent_vat(): void
    {
        $expected = [0 => [0.0, 0.0, 0.0], 10 => [200.0, 40.0, 240.0], 15 => [300.0, 60.0, 360.0]];
        foreach ($expected as $pct => $amounts) {
            $t = CommissionCalculator::totals(CommissionCalculator::commission(2000, $pct), 'ht_plus_vat', 20.0);
            $this->assertSame($amounts, [$t['subtotal_ht'], $t['vat_amount'], $t['total_ttc']], $pct.' %');
        }
        $this->assertSame([49.99, 10.0, 59.99], array_values(array_intersect_key(CommissionCalculator::totals(CommissionCalculator::commission(333.25, 15), 'ht_plus_vat', 20.0), ['subtotal_ht' => 0, 'vat_amount' => 0, 'total_ttc' => 0])));
    }

    public function test_zero_rate_booking_owes_no_commission_and_writes_no_ledger_entry(): void
    {
        $this->m->update(['price_solo' => 2000]);
        $this->spa->partner->update(['commission_pct' => 0]);
        $this->reload();
        $booking = $this->completed();
        $this->assertSame([0.0, 0.0, 0.0, 2000.0], [(float) $booking->commission_pct, (float) $booking->commission_amount, $booking->commissionDue(), $booking->netDue()]);
        $this->assertSame(0, LedgerEntry::where('booking_id', $booking->id)->count());
    }

    public function test_later_rate_and_vat_changes_leave_past_bookings_and_issued_invoices_untouched(): void
    {
        $this->m->update(['price_solo' => 2000]);
        $this->spa->partner->update(['commission_pct' => 15]);
        $this->reload();
        $booking = $this->completed();
        $this->unlock('ht_plus_vat', 20.0);
        $this->travelTo($this->periodStart->addMonth()->day(6)->setTime(10, 0)->toMutable());
        Queue::fake([GenerateInvoicePdf::class, GenerateReceiptPdf::class, GenerateCreditNotePdf::class]);
        $invoice = app(InvoiceIssuer::class)->issue(app(InvoiceDrafter::class)->draft($this->partner(), $this->period), $this->admin);
        $ledger = LedgerEntry::where('booking_id', $booking->id)->get(['id', 'amount'])->toArray();

        $this->spa->partner->update(['commission_pct' => 10]);
        config(['hl.launch_commission_free' => true, 'hl.default_commission_pct' => 5]);
        app(BillingSettings::class)->set('vat_rate', 10.0);
        $this->artisan('hl:reconcile-commissions');

        $this->assertSame([15.0, 300.0, 300.0], [(float) $booking->fresh()->commission_pct, (float) $booking->fresh()->commission_amount, $booking->fresh()->commissionDue()]);
        $this->assertSame($ledger, LedgerEntry::where('booking_id', $booking->id)->get(['id', 'amount'])->toArray());
        $invoice->refresh();
        $this->assertSame([300.0, 20.0, 60.0, 360.0], [(float) $invoice->subtotal_ht, (float) $invoice->vat_rate, (float) $invoice->vat_amount, (float) $invoice->total_ttc]);
        $this->assertSame(15.0, (float) $invoice->lines->first()->commission_pct);
    }

    private function assertReversedCreditShowsNothingAvailable(string $html): void
    {
        $html = str_replace(['&nbsp;', "\u{00A0}"], ' ', $html); // la devise est liée au montant par une espace insécable
        $rows = array_filter(explode('<tr', $html), fn (string $row) => str_contains($row, __('billing.credit_status_reversed')) && str_contains($row, 'MAD'));
        $this->assertNotEmpty($rows, 'la ligne du crédit annulé doit être affichée');
        foreach ($rows as $row) {
            $this->assertStringNotContainsString('text-success-600', $row);
            $this->assertStringContainsString('0,00 MAD', $row);
        }
    }

    /** @return array{subtotal_ht: float, vat_amount: float, total_ttc: float} */
    private function expected(float $commission, string $mode, ?float $rate): array
    {
        return match ($mode) {
            'ht_plus_vat' => ['subtotal_ht' => round($commission, 2), 'vat_amount' => round($commission * $rate / 100, 2), 'total_ttc' => round($commission * (1 + $rate / 100), 2)],
            'ttc_included' => ['subtotal_ht' => round($commission / (1 + $rate / 100), 2), 'vat_amount' => round($commission - round($commission / (1 + $rate / 100), 2), 2), 'total_ttc' => round($commission, 2)],
            default => ['subtotal_ht' => round($commission, 2), 'vat_amount' => 0.0, 'total_ttc' => round($commission, 2)],
        };
    }

    /** @param array{subtotal_ht: float, vat_amount: float, total_ttc: float} $expected */
    private function assertAmounts(array $expected, mixed $ht, mixed $vat, mixed $ttc, string $label): void
    {
        $this->assertEqualsWithDelta($expected['subtotal_ht'], (float) $ht, 0.001, "$label : HT");
        $this->assertEqualsWithDelta($expected['vat_amount'], (float) $vat, 0.001, "$label : TVA");
        $this->assertEqualsWithDelta($expected['total_ttc'], (float) $ttc, 0.001, "$label : TTC");
    }

    /** @return array{subtotal_ht: float, vat_amount: float, total_ttc: float} */
    private function pick(array $totals): array
    {
        return ['subtotal_ht' => (float) $totals['subtotal_ht'], 'vat_amount' => (float) $totals['vat_amount'], 'total_ttc' => (float) $totals['total_ttc']];
    }

    private function completed(): Booking
    {
        $result = $this->submit($this->intent('10:00', ['treatment' => $this->m->id, 'party' => 1]));
        $this->assertTrue($result['ok'], $result['error'] ?? '');
        $booking = $result['booking'];
        $this->bookings->accept($booking, 'partner');
        $this->travelTo($booking->end_at->addHours(5)->toMutable());
        $this->bookings->complete($booking, 'admin');
        $this->travelBack();

        return $booking->fresh();
    }

    private function unlock(string $mode, ?float $rate): void
    {
        $this->artisan('hl:billing-mark-legacy', ['--apply' => true])->assertSuccessful();
        $this->app->bind(BillingGate::class, fn ($app, array $params) => new class($params['settings'] ?? $app->make(BillingSettings::class)) extends BillingGate
        {
            protected function issuanceLotsDelivered(): bool
            {
                return true;
            }
        });
        $s = app(BillingSettings::class);
        $this->actingAs($this->admin);
        $s->set('vat_mode', $mode);
        if ($rate !== null) {
            $s->set('vat_rate', $rate);
        }
        $s->set('accountant_validated_at', '2026-12-15');
        foreach (BillingSettings::ISSUER_REQUIRED as $f) {
            $s->set('issuer.'.$f, $f === 'ice' ? '001234567000089' : 'HL '.$f);
        }
        $this->spa->partner->update(['legal_form' => 'SARL', 'tax_id' => 'IF123', 'registry_number' => 'RC456', 'ice' => '001234567000089',
            'billing_address' => '1 rue Test', 'billing_city' => 'Marrakech', 'billing_email' => 'compta@example.test']);
        config(['hl.billing.acceptance_ref' => 'Recette staging', 'hl.billing.owner_authorization_ref' => 'Accord écrit']);
        $s->set('enabled', true);
        auth()->logout();
    }

    private function partner(): Partner
    {
        return $this->spa->partner->fresh();
    }
}
