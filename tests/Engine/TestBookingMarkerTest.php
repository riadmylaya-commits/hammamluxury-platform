<?php

namespace Tests\Engine;

use App\Filament\Shared\FinanceStats;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\User;

/** Réservation d'essai marquée une à une : conservée, mais hors disponibilités, statistiques et commissions. Commission de lancement à 0 %. */
class TestBookingMarkerTest extends EngineTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('fr');
        $this->spa();
        $cabin = $this->type('massage', 'Cabine de massage', 'unit');
        $this->resource($cabin, 'Cabine 1', 1);
        $this->treatment('massage', 'Massage', [['type' => 'massage', 'duration' => 60]], 1, ['price_solo' => 400]);
    }

    public function test_marked_booking_frees_the_slot_and_is_kept(): void
    {
        $first = $this->book('essai', '10:00', [['massage', 1]], true);
        $this->book('occupé', '10:00', [['massage', 1]], false);

        $first->markTest(true, 'admin');
        $this->assertNotNull($this->book('libéré', '10:00', [['massage', 1]], true));
        $this->assertTrue(Booking::whereKey($first->id)->exists());
        $this->assertSame('confirmed', $first->fresh()->status);
        $this->assertSame(1, Booking::real()->where('spa_id', $this->spa->id)->count());
        $this->assertSame(1, $first->events()->where('type', 'test:marked')->count());
        $this->assertSame('Réservation marquée comme test', $first->events()->where('type', 'test:marked')->first()->label());

        try {
            $first->markTest(false, 'admin');
            $this->fail('Créneau repris : la marque ne doit pas pouvoir être retirée');
        } catch (\LogicException) {
            $this->assertTrue($first->fresh()->is_test);
        }
    }

    public function test_marked_booking_is_left_out_of_finance(): void
    {
        $b = $this->book('essai', '10:00', [['massage', 1]], true);
        $b->forceFill(['status' => 'completed', 'commission_pct' => 15, 'commission_amount' => 60])->save();
        $this->assertSame(60.0, $b->commissionDue());

        $b->markTest(true, 'admin');
        $this->assertSame(0.0, $b->fresh()->commissionDue());
        $stats = FinanceStats::month(Booking::query(), null, $b->start_at->format('Y-m'));
        $this->assertSame(0.0, (float) $stats['commission_accrued']);
    }

    public function test_booking_on_a_demo_listing_is_a_test_from_the_start(): void
    {
        $real = $this->book('réelle', '09:00', [['massage', 1]], true);
        $this->assertFalse((bool) $real->fresh()->is_test);

        $this->spa->update(['is_demo' => true]);
        $b = $this->book('fictive', '10:00', [['massage', 1]], true);
        $this->assertTrue((bool) $b->fresh()->is_test);
        $this->assertFalse((bool) $real->fresh()->is_test);
        $this->assertNotNull($this->book('même créneau', '10:00', [['massage', 1]], true));

        $b->forceFill(['status' => 'completed', 'commission_pct' => 15, 'commission_amount' => 60])->save();
        $this->assertSame(0.0, $b->fresh()->commissionDue());
    }

    public function test_invoices_and_payments_of_a_demo_partner_are_kept_out_of_totals(): void
    {
        $invoice = Invoice::create(['partner_id' => $this->spa->partner_id, 'period' => now()->format('Y-m'), 'status' => 'paid', 'currency' => 'MAD', 'number' => 'HL-TEST-00001',
            'issued_at' => now(), 'due_at' => now()->addDays(30), 'subtotal_ht' => 100, 'vat_mode' => 'none', 'vat_rate' => 0, 'vat_amount' => 0, 'total_ttc' => 100, 'balance' => 0,
            'partner_snapshot' => [], 'issuer_snapshot' => [], 'lines_count' => 0]);
        InvoicePayment::create(['invoice_id' => $invoice->id, 'partner_id' => $invoice->partner_id, 'amount' => 100, 'paid_on' => now()->toDateString(), 'method' => 'transfer', 'currency' => 'MAD', 'idempotency_key' => 'essai-1', 'confirmed_by' => User::factory()->create()->id, 'confirmed_at' => now(), 'balance_after' => 0]);

        foreach ([null, $this->spa->partner_id] as $partner) {
            $stats = FinanceStats::month(Booking::query(), $partner);
            $this->assertSame(100.0, $stats['commission_invoiced']);
            $this->assertSame(100.0, $stats['commission_paid']);
        }

        $this->spa->update(['is_demo' => true]);
        foreach ([null, $this->spa->partner_id] as $partner) {
            $stats = FinanceStats::month(Booking::query(), $partner);
            $this->assertSame(0.0, $stats['commission_invoiced']);
            $this->assertSame(0.0, $stats['commission_paid']);
        }
        $this->assertTrue($invoice->fresh()->exists);
    }

    public function test_launch_commission_is_zero_and_future_rate_is_kept(): void
    {
        config(['hl.launch_commission_free' => true]);
        $rate = $this->spa->partner->commissionPct();
        $b = $this->book('lancement', '11:00', [['massage', 1]], true);
        $this->assertSame(0.0, (float) $b->commission_pct);
        $this->assertSame(0.0, (float) $b->commission_amount);
        $this->assertSame(400.0, $b->netForPartner());
        $this->assertSame($rate, $this->spa->partner->fresh()->commissionPct());
        $this->assertGreaterThan(0, $rate);
    }

    public function test_payment_label_follows_what_is_really_due(): void
    {
        $b = $this->book('annulée', '12:00', [['massage', 1]], true);
        $this->assertSame('À payer sur place', $b->paymentLabel());
        $b->forceFill(['status' => 'cancelled', 'cancel_fee' => null])->save();
        $this->assertSame('Aucun montant dû', $b->paymentLabel());
        $b->forceFill(['cancel_fee' => 400])->save();
        $this->assertSame('Frais à régler à l’établissement', $b->paymentLabel());
        $this->assertSame(400.0, $b->amountDue());
        $this->assertSame(400.0, $b->netDue());
    }

    public function test_recover_link_is_on_the_home_page(): void
    {
        foreach (['fr' => 'Retrouver ma réservation', 'en' => 'Find my booking'] as $l => $label) {
            $r = $this->get("/$l")->assertOk()->assertSee("/$l/retrouver-ma-reservation", false);
            $label && $r->assertSee($label);
        }
    }
}
