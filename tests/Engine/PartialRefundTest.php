<?php

namespace Tests\Engine;

use App\Domain\Booking\BookingException;
use App\Filament\Admin\Resources\BookingResource\Pages\ViewBooking;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingRefund;
use App\Models\LedgerEntry;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Str;
use Livewire\Livewire;
use LogicException;

/** Remboursement partiel déclaré : base de commission, arrondis, cumul, doublons, historique. Base de test uniquement. */
class PartialRefundTest extends BookingFlowTestCase
{
    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function completed(): Booking
    {
        $result = $this->submit($this->intent('10:00', ['treatment' => $this->m->id, 'party' => 1]));
        $this->assertTrue($result['ok'], $result['error'] ?? '');
        $booking = $result['booking'];
        $this->bookings->accept($booking, 'partner');
        $this->travelTo($booking->end_at->addHours(5)->toMutable());
        $this->bookings->complete($booking, 'admin');

        return $booking->fresh();
    }

    private function balance(Booking $booking): float
    {
        return round((float) LedgerEntry::where('booking_id', $booking->id)->whereIn('type', LedgerEntry::COMMISSION_TYPES)->sum('amount'), 2);
    }

    private function refund(Booking $booking, mixed $amount, bool $confirm = false, string $actor = 'partner', ?string $token = null): BookingRefund
    {
        return $this->bookings->recordPartialRefund($booking, $actor, $amount, 'Soin écourté', $token ?? (string) Str::uuid(), null, $confirm);
    }

    private function assertRefused(string $messageKey, callable $run): void
    {
        try {
            $run();
            $this->fail('exception attendue : '.$messageKey);
        } catch (BookingException $e) {
            $this->assertSame('refund', $e->reason);
            $this->assertStringStartsWith(Str::before(__('booking.'.$messageKey), ':max'), $e->getMessage());
        }
    }

    public function test_partial_refund_reduces_the_commission_base_proportionally_and_keeps_history(): void
    {
        $booking = $this->completed();
        $this->assertSame(400.0, $booking->amountDue());
        $this->assertSame(60.0, $this->balance($booking));

        $refund = $this->refund($booking, '100,00');
        $booking->refresh();
        $this->assertSame(100.0, $refund->amount);
        $this->assertSame(100.0, $booking->refundedAmount());
        $this->assertSame(300.0, $booking->amountDue());
        $this->assertSame(45.0, $booking->commissionDue());
        $this->assertSame(255.0, $booking->netDue());
        $this->assertSame(300.0, $booking->refundableAmount());
        $this->assertSame('completed', $booking->status);
        $this->assertSame('on_site', $booking->payment_status, 'un remboursement partiel ne change pas le statut de paiement déclaré');
        $this->assertSame(45.0, $this->balance($booking));

        $entries = LedgerEntry::where('booking_id', $booking->id)->orderBy('id')->get();
        $this->assertSame([60.0, -15.0], $entries->pluck('amount')->all());
        $this->assertSame('commission_reversal', $entries[1]->type);
        $this->assertSame($entries[0]->id, $entries[1]->corrects_entry_id);
        $this->assertSame(1, $booking->events()->where('type', 'refund:partial')->count());
        $this->assertSame(1, ActivityLog::where('action', 'booking.partial_refund')->count());
        $this->assertSame(0.0, (float) $booking->fresh()->total - 400.0, 'le montant de la réservation n’est jamais réécrit');
    }

    public function test_successive_refunds_never_drift_and_the_last_one_makes_the_booking_fully_refunded(): void
    {
        $booking = $this->completed();
        $expected = [[133.33, 266.67, 40.0], [133.33, 133.34, 20.0], [133.34, 0.0, 0.0]];
        foreach ($expected as $i => [$amount, $due, $commission]) {
            $this->refund($booking, $amount, confirm: $i > 0);
            $booking->refresh();
            $this->assertSame($due, $booking->amountDue());
            $this->assertSame($commission, $booking->commissionDue());
            $this->assertSame($commission, $this->balance($booking), 'le grand livre suit la commission due au centime');
        }
        $this->assertSame(400.0, $booking->refundedAmount());
        $this->assertSame('refunded', $booking->payment_status);
        $this->assertSame(0.0, $booking->refundableAmount());
        $this->assertSame(3, BookingRefund::where('booking_id', $booking->id)->count());
        $this->assertSame([60.0, -20.0, -20.0, -20.0], LedgerEntry::where('booking_id', $booking->id)->orderBy('id')->pluck('amount')->all());
        $this->assertRefused('refund_not_allowed', fn () => $this->refund($booking, 0.01));

        try {
            $this->bookings->setPaymentStatus($booking, 'admin', 'paid');
            $this->fail('le statut ne quitte pas « remboursé » tant que les saisies couvrent le total');
        } catch (BookingException $e) {
            $this->assertSame(__('booking.refund_total_reached'), $e->getMessage());
        }
        $this->bookings->reversePartialRefund(BookingRefund::where('booking_id', $booking->id)->orderByDesc('id')->first(), 'admin', 'Erreur de saisie');
        $booking->refresh();
        $this->assertSame('paid', $booking->payment_status);
        $this->assertSame(133.34, $booking->amountDue());
        $this->assertSame(20.0, $this->balance($booking));
    }

    public function test_rounding_a_refund_too_small_to_move_the_commission_adds_no_ledger_entry(): void
    {
        $booking = $this->completed();
        $this->refund($booking, 0.01);
        $booking->refresh();
        $this->assertSame(399.99, $booking->amountDue());
        $this->assertSame(60.0, $booking->commissionDue());
        $this->assertSame(1, LedgerEntry::where('booking_id', $booking->id)->count());

        $this->refund($booking, 0.03);
        $booking->refresh();
        $this->assertSame(399.96, $booking->amountDue());
        $this->assertSame(59.99, $booking->commissionDue());
        $this->assertSame(59.99, $this->balance($booking));
    }

    public function test_invalid_amounts_and_states_are_refused_without_any_write(): void
    {
        $booking = $this->completed();
        foreach ([0, '0,00', -5, '10.005', 'abc', '', '1e2'] as $bad) {
            $this->assertRefused('refund_invalid_amount', fn () => $this->refund($booking, $bad));
        }
        $this->assertRefused('refund_exceeds', fn () => $this->refund($booking, 400.01));
        $this->assertRefused('refund_reason_required', fn () => $this->bookings->recordPartialRefund($booking, 'admin', 10, '  ', 'jeton'));
        try {
            $this->bookings->recordPartialRefund($booking, 'client', 10, 'x', 'jeton');
            $this->fail('acteur client refusé');
        } catch (BookingException $e) {
            $this->assertSame(403, $e->status);
        }
        $this->assertSame(0, BookingRefund::count());
        $this->assertSame(60.0, $this->balance($booking));

        $this->travelBack();
        $confirmed = $this->submit($this->intent('12:00', ['treatment' => $this->m->id, 'party' => 1]))['booking'];
        $this->bookings->accept($confirmed, 'partner');
        $this->assertRefused('refund_not_allowed', fn () => $this->refund($confirmed, 10));
        $this->assertSame(0, BookingRefund::count());
    }

    public function test_double_submission_and_identical_amounts_do_not_create_a_second_refund(): void
    {
        $booking = $this->completed();
        $first = $this->refund($booking, 50, token: 'saisie-1');
        $replay = $this->refund($booking, 50, token: 'saisie-1');
        $this->assertSame($first->id, $replay->id);
        $this->assertSame(1, BookingRefund::count());
        $this->assertSame(50.0, $booking->fresh()->refundedAmount());

        $this->assertRefused('refund_duplicate', fn () => $this->refund($booking, 50, token: 'saisie-2'));
        $this->assertSame(1, BookingRefund::count());

        $this->refund($booking, 50, confirm: true, token: 'saisie-2');
        $this->assertSame(100.0, $booking->fresh()->refundedAmount());
        $this->assertSame(45.0, $this->balance($booking));
    }

    public function test_admin_reversal_adds_a_linked_line_and_restores_the_commission(): void
    {
        $booking = $this->completed();
        $refund = $this->refund($booking, 100);
        try {
            $this->bookings->reversePartialRefund($refund, 'partner', 'Erreur');
            $this->fail('réservé à l’Admin');
        } catch (BookingException $e) {
            $this->assertSame(403, $e->status);
        }
        $reversal = $this->bookings->reversePartialRefund($refund, 'admin', 'Erreur de saisie');
        $again = $this->bookings->reversePartialRefund($refund, 'admin', 'Erreur de saisie');
        $this->assertSame($reversal->id, $again->id);
        $this->assertSame(-100.0, $reversal->amount);
        $this->assertSame($refund->id, $reversal->reverses_id);
        $booking->refresh();
        $this->assertSame(0.0, $booking->refundedAmount());
        $this->assertSame(60.0, $booking->commissionDue());
        $this->assertSame([60.0, -15.0, 15.0], LedgerEntry::where('booking_id', $booking->id)->orderBy('id')->pluck('amount')->all());
        $this->assertSame(2, BookingRefund::where('booking_id', $booking->id)->count(), 'la saisie d’origine reste dans l’historique');
        $this->assertRefused('refund_not_allowed', fn () => $this->bookings->reversePartialRefund($reversal, 'admin', 'x'));

        $this->refund($booking, 100, token: 'apres-annulation');
        $this->assertSame(100.0, $booking->fresh()->refundedAmount(), 'une saisie annulée ne compte plus comme doublon');
    }

    public function test_refund_lines_are_append_only(): void
    {
        $refund = $this->refund($this->completed(), 10);
        try {
            $refund->update(['amount' => 1]);
            $this->fail('modification interdite');
        } catch (LogicException) {
        }
        $this->expectException(LogicException::class);
        $refund->delete();
    }

    public function test_partner_entered_booking_carries_no_commission_before_or_after_a_partial_refund(): void
    {
        $booking = $this->completed();
        Booking::whereKey($booking->id)->update(['source' => 'partner']);
        $booking->refresh();
        $this->refund($booking, 100);
        $this->assertSame(0.0, $booking->fresh()->commissionDue());
    }

    public function test_admin_booking_page_records_a_partial_refund_and_refuses_an_amount_above_the_remainder(): void
    {
        $booking = $this->completed();
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret-test', 'role' => 'admin', 'email_verified_at' => now()]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ViewBooking::class, ['record' => $booking->id])
            ->assertActionVisible('partialRefund')->assertActionHidden('reverseRefund')
            ->callAction('partialRefund', ['amount' => '400.01', 'reason' => 'Trop'])->assertHasActionErrors(['amount']);
        $this->assertSame(0, BookingRefund::count());

        Livewire::test(ViewBooking::class, ['record' => $booking->id])
            ->callAction('partialRefund', ['amount' => '120.50', 'reason' => 'Soin écourté'])->assertHasNoActionErrors()
            ->assertSee(__('partner.refunds_history'))->assertActionVisible('reverseRefund')->assertSee('41,93')
            ->callAction('reverseRefund', ['refund' => BookingRefund::sole()->id, 'reason' => 'Erreur de saisie'])->assertHasNoActionErrors()
            ->assertDontSee('41,93')->assertActionHidden('reverseRefund')
            ->callAction('partialRefund', ['amount' => '120.50', 'reason' => 'Soin écourté', 'confirm_duplicate' => true])->assertHasNoActionErrors();
        $refund = BookingRefund::where('amount', '>', 0)->whereDoesntHave('reversal')->sole();
        $this->assertSame(120.5, $refund->amount);
        $this->assertSame('admin', $refund->actor);
        $this->assertSame(auth()->id(), $refund->user_id);
        $this->assertSame(41.93, $booking->fresh()->commissionDue());
    }

    public function test_partner_booking_sheet_lists_each_refund_with_amount_and_reason(): void
    {
        $booking = $this->completed();
        $this->refund($booking, '120,50');
        $this->actingAs($this->spa->partner->user);
        Filament::setCurrentPanel(Filament::getPanel('partner'));
        Filament::setTenant($this->spa);

        Livewire::test(\App\Filament\Partner\Resources\BookingResource\Pages\ViewBooking::class, ['record' => $booking->id])
            ->assertSee(__('partner.refunds_history'))->assertSee('Soin écourté')->assertSee('120,50')->assertActionVisible('partialRefund')->assertActionHidden('reverseRefund');
    }
}
