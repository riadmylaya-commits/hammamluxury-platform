<?php

namespace Tests\Engine;

use App\Domain\Booking\BookingException;
use App\Filament\Admin\Resources\BookingRefundRequestResource\Pages\ListBookingRefundRequests;
use App\Filament\Partner\Resources\BookingResource\Pages\ViewBooking;
use App\Mail\RefundRequestMail;
use App\Models\Booking;
use App\Models\BookingRefund;
use App\Models\BookingRefundRequest;
use App\Models\LedgerEntry;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

/** Remboursement déclaré par le partenaire : en attente de validation, sans effet sur la commission avant l'acceptation par l'administration. */
class RefundRequestTest extends BookingFlowTestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret-test', 'role' => 'admin', 'email_verified_at' => now()]);
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function completed(string $time = '10:00'): Booking
    {
        $result = $this->submit($this->intent($time, ['treatment' => $this->m->id, 'party' => 1]));
        $this->assertTrue($result['ok'], $result['error'] ?? '');
        $booking = $result['booking'];
        $this->bookings->accept($booking, 'partner');
        $this->travelTo($booking->end_at->addHours(5)->toMutable());
        $this->bookings->complete($booking, 'admin');

        return $booking->fresh();
    }

    private function evidence(): string
    {
        $path = BookingRefundRequest::EVIDENCE_DIR.'/'.Str::random(20).'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 justificatif');

        return $path;
    }

    private function ask(Booking $booking, mixed $amount, bool $confirm = false, ?string $token = null, ?string $evidence = null): BookingRefundRequest
    {
        return $this->bookings->requestRefund($booking, $this->spa->partner->user, $amount, 'Soin écourté', $evidence ?? $this->evidence(), $token ?? (string) Str::uuid(), $confirm);
    }

    private function balance(Booking $booking): float
    {
        return round((float) LedgerEntry::where('booking_id', $booking->id)->whereIn('type', LedgerEntry::COMMISSION_TYPES)->sum('amount'), 2);
    }

    private function assertRefused(string $key, callable $run, int $status = 422): void
    {
        try {
            $run();
            $this->fail('exception attendue : '.$key);
        } catch (BookingException $e) {
            $this->assertStringStartsWith(Str::before(__('booking.'.$key), ':max'), $e->getMessage());
            $this->assertSame($status, $e->status);
        }
    }

    public function test_a_pending_request_changes_neither_the_booking_nor_the_commission(): void
    {
        $booking = $this->completed();
        $before = [$booking->commissionDue(), $this->balance($booking), $booking->payment_status];

        $request = $this->ask($booking, '120,50');

        $this->assertSame('pending', $request->status);
        $this->assertSame(120.5, $request->amount);
        $this->assertSame($this->spa->id, $request->spa_id);
        $booking->refresh();
        $this->assertSame($before, [$booking->commissionDue(), $this->balance($booking), $booking->payment_status]);
        $this->assertSame(0.0, $booking->refundedAmount());
        $this->assertSame(0, BookingRefund::count());
        $this->assertTrue($booking->events()->where('type', 'refund:requested')->exists());
        Mail::assertQueued(RefundRequestMail::class, fn (RefundRequestMail $m) => $m->event === 'requested' && $m->hasTo($this->admin->email));
    }

    public function test_acceptance_recalculates_the_commission_on_the_amount_kept_by_the_client_and_notifies_the_partner(): void
    {
        $booking = $this->completed();
        $rate = (float) $booking->commission_pct;
        $request = $this->ask($booking, 120);

        $decided = $this->bookings->decideRefundRequest($request, $this->admin, 'accepted', 'Justificatif conforme');

        $this->assertSame('accepted', $decided->status);
        $this->assertSame($this->admin->id, $decided->decided_by);
        $refund = BookingRefund::sole();
        $this->assertSame($refund->id, $decided->refund_id);
        $this->assertSame('admin', $refund->actor);
        $booking->refresh();
        $this->assertSame(120.0, $booking->refundedAmount());
        $this->assertSame(round((400 - 120) * $rate / 100, 2), $booking->commissionDue());
        $this->assertSame($booking->commissionDue(), $this->balance($booking));
        Mail::assertQueued(RefundRequestMail::class, fn (RefundRequestMail $m) => $m->event === 'accepted' && $m->hasTo($this->spa->partner->user->email));

        // Rejouer la décision ne crée pas de second remboursement ; la décision inverse est refusée.
        $this->bookings->decideRefundRequest($request->fresh(), $this->admin, 'accepted');
        $this->assertSame(1, BookingRefund::count());
        $this->assertRefused('refund_request_already_decided', fn () => $this->bookings->decideRefundRequest($request->fresh(), $this->admin, 'refused', 'Trop tard'), 409);
    }

    public function test_refusal_requires_a_reason_keeps_the_commission_and_notifies_the_partner(): void
    {
        $booking = $this->completed();
        $due = $booking->commissionDue();
        $request = $this->ask($booking, 400);

        $this->assertRefused('refund_refusal_reason_required', fn () => $this->bookings->decideRefundRequest($request, $this->admin, 'refused', '  '));
        $this->bookings->decideRefundRequest($request, $this->admin, 'refused', 'Justificatif illisible');

        $this->assertSame('refused', $request->fresh()->status);
        $this->assertSame('Justificatif illisible', $request->fresh()->decision_note);
        $this->assertSame($due, $booking->fresh()->commissionDue());
        $this->assertSame('on_site', $booking->fresh()->payment_status);
        $this->assertSame(0, BookingRefund::count());
        Mail::assertQueued(RefundRequestMail::class, fn (RefundRequestMail $m) => $m->event === 'refused');
        // Une demande refusée ne bloque pas une nouvelle demande.
        $this->assertSame('pending', $this->ask($booking, 400)->status);
    }

    public function test_full_refund_request_zeroes_the_commission_only_once_accepted(): void
    {
        $booking = $this->completed();
        $request = $this->ask($booking, 400);
        $this->assertGreaterThan(0, $booking->fresh()->commissionDue());

        $this->bookings->decideRefundRequest($request, $this->admin, 'accepted');

        $this->assertSame('refunded', $booking->fresh()->payment_status);
        $this->assertSame(0.0, $booking->fresh()->commissionDue());
        $this->assertSame(0.0, $this->balance($booking));
    }

    public function test_duplicates_pending_totals_and_successive_requests(): void
    {
        $booking = $this->completed();
        $token = (string) Str::uuid();
        $first = $this->ask($booking, 150, token: $token);
        $this->assertSame($first->id, $this->ask($booking, 150, token: $token)->id);
        $this->assertRefused('refund_duplicate', fn () => $this->ask($booking, 150));
        $this->assertRefused('refund_exceeds_pending', fn () => $this->ask($booking, 250.01));
        $second = $this->ask($booking, 150, confirm: true);
        $this->assertSame(2, BookingRefundRequest::count());

        $this->bookings->decideRefundRequest($first, $this->admin, 'accepted');
        $this->bookings->decideRefundRequest($second, $this->admin, 'accepted');
        $this->assertSame(300.0, $booking->fresh()->refundedAmount());
        $this->assertRefused('refund_exceeds', fn () => $this->ask($booking, 100.01));
        $this->bookings->decideRefundRequest($this->ask($booking, 100), $this->admin, 'accepted');
        $this->assertSame('refunded', $booking->fresh()->payment_status);
        $this->assertSame(0.0, $this->balance($booking));
        $this->assertRefused('refund_not_allowed', fn () => $this->ask($booking, 1));
    }

    public function test_accepting_a_request_already_entered_directly_by_the_admin_does_not_count_it_twice(): void
    {
        $booking = $this->completed();
        $request = $this->ask($booking, 100);
        $this->travel(1)->minutes();
        $direct = $this->bookings->recordPartialRefund($booking, 'admin', 100, 'Saisie directe', 'direct');

        $this->assertRefused('refund_already_recorded', fn () => $this->bookings->decideRefundRequest($request, $this->admin, 'accepted'));
        $this->assertSame('pending', $request->fresh()->status);
        $this->assertSame(100.0, $booking->fresh()->refundedAmount());

        $this->bookings->reversePartialRefund($direct, 'admin', 'Erreur');
        $this->bookings->decideRefundRequest($request, $this->admin, 'accepted');
        $this->assertSame(100.0, $booking->fresh()->refundedAmount());
    }

    public function test_invalid_declarations_write_nothing(): void
    {
        $booking = $this->completed();
        foreach (['0', '-5', '1e3', 'abc', '10.999', ''] as $amount) {
            $this->assertRefused('refund_invalid_amount', fn () => $this->ask($booking, $amount));
        }
        $this->assertRefused('refund_reason_required', fn () => $this->bookings->requestRefund($booking, $this->spa->partner->user, 10, ' ', $this->evidence(), 't'));
        // Justificatif obligatoire, et seulement un fichier du dossier privé des justificatifs de remboursement.
        Storage::disk('local')->put('invoices/HL-2026-000001.pdf', 'facture');
        foreach ([null, '', 'invoices/HL-2026-000001.pdf', BookingRefundRequest::EVIDENCE_DIR.'/../invoices/HL-2026-000001.pdf', BookingRefundRequest::EVIDENCE_DIR.'/absent.pdf'] as $path) {
            $this->assertRefused('refund_evidence_required', fn () => $this->bookings->requestRefund($booking, $this->spa->partner->user, 10, 'Motif', $path, (string) Str::uuid()));
        }
        $this->assertSame(0, BookingRefundRequest::count());
    }

    public function test_the_partner_can_no_longer_reduce_the_commission_alone(): void
    {
        $booking = $this->completed();
        $due = $booking->commissionDue();

        $this->assertRefused('admin_only', fn () => $this->bookings->recordPartialRefund($booking, 'partner', 100, 'Motif', 't'), 403);
        $this->assertRefused('refund_admin_only', fn () => $this->bookings->setPaymentStatus($booking, 'partner', 'refunded'), 403);
        $this->assertRefused('admin_only', fn () => $this->bookings->decideRefundRequest($this->ask($booking, 50), $this->spa->partner->user, 'accepted'), 403);
        $this->assertSame($due, $booking->fresh()->commissionDue());
        $this->assertSame(0, BookingRefund::count());

        $this->bookings->setPaymentStatus($booking, 'admin', 'refunded');
        $this->assertRefused('refund_admin_only', fn () => $this->bookings->setPaymentStatus($booking, 'partner', 'paid'), 403);
        $this->assertSame(0.0, $booking->fresh()->commissionDue());
    }

    public function test_partner_sheet_sends_a_request_with_evidence_and_shows_it_pending(): void
    {
        $booking = $this->completed();
        $due = $booking->commissionDue();
        $this->actingAs($this->spa->partner->user);
        Filament::setCurrentPanel(Filament::getPanel('partner'));
        Filament::setTenant($this->spa);

        Livewire::test(ViewBooking::class, ['record' => $booking->id])
            ->callAction('partialRefund', ['amount' => '100', 'reason' => 'Soin écourté'])->assertHasActionErrors(['evidence']);
        $this->assertSame(0, BookingRefundRequest::count());

        Livewire::test(ViewBooking::class, ['record' => $booking->id])
            ->callAction('partialRefund', ['amount' => '100', 'reason' => 'Soin écourté', 'evidence' => [UploadedFile::fake()->create('recu.pdf', 20, 'application/pdf')]])
            ->assertHasNoActionErrors()->assertNotified(__('partner.refund_request_sent'))
            ->assertSee(__('partner.refund_requests'))->assertSee(__('partner.refund_request_statuses.pending'));
        $request = BookingRefundRequest::sole();
        $this->assertSame('pending', $request->status);
        $this->assertStringStartsWith(BookingRefundRequest::EVIDENCE_DIR.'/', $request->evidence_path);
        Storage::disk('local')->assertExists($request->evidence_path);
        $this->assertSame($due, $booking->fresh()->commissionDue());
        $this->assertSame(0, BookingRefund::count());
    }

    public function test_admin_list_accepts_refuses_and_serves_the_evidence_to_admins_only(): void
    {
        $booking = $this->completed();
        $accepted = $this->ask($booking, 100);
        $refused = $this->ask($booking, 50);

        $this->actingAs($this->spa->partner->user);
        $this->get('/admin/booking-refund-requests')->assertForbidden();
        $this->get('/storage/'.$accepted->evidence_path)->assertStatus(403);

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(ListBookingRefundRequests::class)
            ->assertCanSeeTableRecords([$accepted, $refused])
            ->callTableAction('evidence', $accepted)->assertFileDownloaded()
            ->callTableAction('refuseRefund', $refused, ['note' => ''])->assertHasTableActionErrors(['note'])
            ->callTableAction('refuseRefund', $refused, ['note' => 'Montant non justifié'])->assertHasNoTableActionErrors()
            ->callTableAction('acceptRefund', $accepted)->assertHasNoTableActionErrors();

        $this->assertSame('accepted', $accepted->fresh()->status);
        $this->assertSame('refused', $refused->fresh()->status);
        $this->assertSame(100.0, $booking->fresh()->refundedAmount());
    }
}
