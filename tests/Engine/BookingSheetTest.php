<?php

namespace Tests\Engine;

use App\Domain\Booking\QuoteBuilder;
use App\Filament\Admin\Resources\SpaResource\Pages\EditSpa;
use App\Filament\Admin\Resources\SpaResource\RelationManagers\ExtrasRelationManager;
use App\Filament\Admin\Widgets\PlatformFinance;
use App\Filament\Partner\Resources\BookingResource\Pages\ViewBooking;
use App\Filament\Partner\Widgets\FinanceOverview;
use App\Filament\Partner\Widgets\StatsOverview;
use App\Filament\Shared\FinanceStats;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\LedgerEntry;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

/** Étape A — fiche réservation partenaire : devis figé, montant commissionnable, paiement, notes internes, passage automatique en terminée. */
class BookingSheetTest extends BookingFlowTestCase
{
    public function test_quote_freezes_steps_included_and_extras_with_commissionable_flag(): void
    {
        $this->hm->update(['included' => ['tea', 'robe']]);
        $this->hm->steps()->first()->update(['label' => 'Hammam & gommage']);
        $this->cr->update(['commissionable' => false]);
        $this->reload();

        $b = $this->submit($this->intent('10:00', ['treatment' => $this->hm->id, 'party' => 2, 'extras' => [$this->cr->id]]))['booking'];
        $line = $b->quote['lines'][0];

        $this->assertSame([['label' => 'Hammam & gommage', 'duration_min' => 45], ['label' => 'Cabine de massage', 'duration_min' => 75]], $line['steps'], 'Composantes figées avec libellé et durée');
        $this->assertSame(['Thé à la menthe', 'Peignoir'], $line['included'], 'Services inclus figés en clair');
        $this->assertSame(0, $line['extras'][0]['commissionable']);
        // couple 1100 + extra 125 × 2 pers = 1350 ; commissionnable = 1100
        $this->assertSame(1350.0, (float) $b->total);
        $this->assertSame(1100.0, (float) $b->commissionable_amount);
        $this->assertSame(165.0, (float) $b->commission_amount, '15 % de 1100, jamais du total');
        $this->assertSame(1185.0, $b->netForPartner());
        $this->assertSame('on_site', $b->payment_status);

        // Une modification ultérieure de la formule ne touche pas l'historique.
        $this->hm->update(['included' => []]);
        $this->hm->steps()->first()->update(['label' => 'Autre']);
        $this->cr->update(['price' => 999]);
        $this->assertSame('Hammam & gommage', $b->fresh()->quote['lines'][0]['steps'][0]['label']);
        $this->assertSame(125.0, (float) $b->fresh()->quote['lines'][0]['extras'][0]['unit_price']);

        $public = QuoteBuilder::publicView($b->quote);
        $this->assertArrayNotHasKey('commissionable', $public);
        $this->assertArrayNotHasKey('commissionable', $public['lines'][0]['extras'][0]);
    }

    public function test_confirmed_bookings_complete_automatically_after_end_and_ledger_uses_commissionable(): void
    {
        $b = $this->submit($this->intent('10:00', ['treatment' => $this->m->id, 'party' => 1]))['booking'];
        Mail::fake();
        $this->bookings->accept($b, 'partner');

        $this->assertSame([], $this->bookings->completePast($b->end_at->addMinutes(239)), 'Pas encore : fenêtre no-show partenaire (end_at + 4 h) ouverte');
        $this->assertSame([$b->id], $this->bookings->completePast($b->end_at->addMinutes(241)));
        $this->assertSame('completed', $b->fresh()->status);
        $this->assertSame(60.0, (float) LedgerEntry::where('booking_id', $b->id)->value('amount'), '15 % de 400');
        $this->assertSame([], $this->bookings->completePast($b->end_at->addDay()), 'Idempotent');
        $this->assertSame('system', $b->events()->where('type', 'completed')->value('actor'));
    }

    public function test_partner_sheet_hides_email_shows_dial_code_notes_and_payment_without_complete_or_cancel(): void
    {
        $b = $this->submit($this->intent('10:00', ['treatment' => $this->hm->id, 'party' => 2, 'extras' => [$this->cr->id]]), [
            'first_name' => 'Claire', 'last_name' => 'Dupont', 'email' => 'claire.dupont@example.test', 'phone' => '+33612345678', 'hotel' => 'Riad Test',
        ])['booking'];
        Mail::fake();
        $this->bookings->accept($b, 'partner');

        $this->actingAs($this->spa->partner->user);
        Filament::setCurrentPanel(Filament::getPanel('partner'));
        Filament::setTenant($this->spa, true);

        $page = Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()])
            ->assertSee('Claire Dupont')->assertSee($b->reference)
            ->assertSee('France (+33)')->assertSee('tel:+33612345678')
            ->assertDontSee('claire.dupont@example.test')
            ->assertSee('Hammam + Massage')->assertSee('Massage crânien')->assertSee('+15 min')
            ->assertSee('Prévisionnel')->assertSee('Commission HammamLuxury (15 %)')->assertSee('Net partenaire')->assertDontSee('Commission prévisionnelle')->assertSee('À payer sur place')
            ->assertDontSee('contactez HammamLuxury')->assertSee('Vous pouvez le déclarer')
            ->assertActionHidden('complete')->assertActionHidden('cancel')->assertActionVisible('payment');

        $page->callAction('payment', ['payment_status' => 'paid'])->assertHasNoActionErrors();
        $this->assertSame('paid', $b->fresh()->payment_status);
        $this->assertTrue($b->events()->where('type', 'payment:paid')->exists());

        $page->callAction('addNote', ['body' => 'Client préfère une masseuse femme'])->assertHasNoActionErrors();
        $this->assertSame(1, $b->notes()->count());
        $this->assertSame($this->spa->partner->user_id, $b->notes()->first()->user_id);
        $page->assertSee('Client préfère une masseuse femme');

        // Le client ne voit jamais les notes internes.
        $this->get(route('booking.show', ['locale' => 'fr', 'token' => $b->manage_token]))
            ->assertOk()->assertDontSee('masseuse femme')->assertDontSee('commissionnable');
    }

    public function test_admin_toggles_extra_commissionability_from_spa_page(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret-test', 'role' => 'admin', 'email_verified_at' => now()]);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ExtrasRelationManager::class, ['ownerRecord' => $this->spa, 'pageClass' => EditSpa::class])
            ->assertCanSeeTableRecords([$this->cr, $this->the])
            ->assertSee('Soumis à commission')
            ->call('updateTableColumnState', 'commissionable', $this->cr->getKey(), false);
        $this->assertFalse($this->cr->fresh()->commissionable);
        $this->assertTrue(ActivityLog::where('action', 'extra.non_commissionable')->exists());
    }

    public function test_partner_dashboard_blocks_link_to_bookings_statement_and_profile(): void
    {
        $b = $this->submit($this->intent('10:00', ['treatment' => $this->hm->id, 'party' => 2]), [
            'first_name' => 'Claire', 'last_name' => 'Dupont', 'email' => 'claire.dupont@example.test', 'phone' => '+33612345678',
        ])['booking'];
        Mail::fake();
        $this->bookings->accept($b, 'partner');

        $this->actingAs($this->spa->partner->user);
        Filament::setCurrentPanel(Filament::getPanel('partner'));
        Filament::setTenant($this->spa, true);

        Livewire::test(StatsOverview::class)
            ->assertSee('/partenaire/'.$this->spa->slug.'/bookings?tableFilters', false)
            ->assertSee('/partenaire/'.$this->spa->slug.'/profile', false)
            ->assertSee('Réponse attendue sous 2 h');

        // Suivi financier : une réservation confirmée est une prévision, jamais une commission acquise ni payée.
        $money = fn (float $v) => number_format($v, 0, ',', "\u{00A0}").' '.config('hl.currency');
        $b->forceFill(['start_at' => now()->endOfMonth()->subHours(2)])->save(); // le suivi porte sur le mois en cours
        $b = $b->fresh();
        $this->assertGreaterThan(0, (float) $b->commission_amount);
        $m = FinanceStats::month(Booking::where('spa_id', $this->spa->id), $this->spa->partner_id);
        $this->assertSame([1, (float) $b->total, 0, 0.0, (float) $b->commission_amount, 0.0, 0.0, 0.0],
            [$m['confirmed_count'], $m['confirmed_total'], $m['performed_count'], $m['performed_total'], $m['commission_forecast'], $m['commission_accrued'], $m['commission_invoiced'], $m['commission_paid']]);
        Livewire::test(FinanceOverview::class)
            ->assertSee('intermédiaire sans encaissement')->assertSee('déclarés par les établissements')
            ->assertSeeInOrder(['Réservations confirmées — prévision', $money((float) $b->total), 'Prestations effectuées', $money(0),
                'Commission prévisionnelle', $money((float) $b->commission_amount), 'Commission acquise', $money(0), 'Commission facturée', $money(0), 'Commission payée à HammamLuxury', $money(0)])
            ->assertSee('Facturation non activée')
            ->assertSee('/partenaire/'.$this->spa->slug.'/commission-statement?period='.now(config('hl.timezone'))->format('Y-m'), false);

        // Prestation déclarée effectuée : la commission devient acquise, toujours pas payée.
        $b->forceFill(['status' => 'completed'])->save();
        $m = FinanceStats::month(Booking::where('spa_id', $this->spa->id), $this->spa->partner_id);
        $this->assertSame([0, 0.0, 1, (float) $b->total, 0.0, (float) $b->commission_amount, 0.0, 0.0],
            [$m['confirmed_count'], $m['confirmed_total'], $m['performed_count'], $m['performed_total'], $m['commission_forecast'], $m['commission_accrued'], $m['commission_invoiced'], $m['commission_paid']]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(PlatformFinance::class)->assertSee('intermédiaire sans encaissement')
            ->assertSeeInOrder(['Prestations effectuées', $money((float) $b->total), 'Commission acquise', $money((float) $b->commission_amount), 'Commission payée à HammamLuxury', $money(0)]);

        // Filtres : un autre mois ou un autre établissement ne montre pas cette prestation ; les calculs sont inchangés.
        $previous = now()->subMonthNoOverflow()->format('Y-m');
        $this->assertSame(0.0, FinanceStats::month(Booking::where('spa_id', $this->spa->id), $this->spa->partner_id, $previous)['commission_accrued']);
        $this->assertSame($m, FinanceStats::month(Booking::where('spa_id', $this->spa->id), $this->spa->partner_id, now()->format('Y-m')));
        Livewire::test(PlatformFinance::class)
            ->assertSee('Tous les établissements')->assertSee($this->spa->name)
            ->set('spaId', (string) $this->spa->id)->assertSeeInOrder(['Commission acquise', $money((float) $b->commission_amount)])
            ->set('spaId', '999999')->assertSeeInOrder(['Commission acquise', $money((float) $b->commission_amount)])
            ->set('spaId', '')->set('period', $previous)->assertSeeInOrder(['Prestations effectu', $money(0), 'Commission acquise', $money(0)])
            ->set('period', '1999-01')->assertSet('period', now(config('hl.timezone'))->format('Y-m'));
        Filament::setCurrentPanel(Filament::getPanel('partner'));
        Filament::setTenant($this->spa, true);
        Livewire::test(FinanceOverview::class)->assertDontSee('Tous les établissements')
            ->set('period', $previous)->assertSeeInOrder(['Commission acquise', $money(0)])
            ->assertSee('commission-statement?period='.$previous, false);
        $b->forceFill(['status' => 'confirmed'])->save();
        Filament::setCurrentPanel(Filament::getPanel('partner'));
        Filament::setTenant($this->spa, true);

        $this->spa->update(['waiting_ttl_hours' => 12]);
        Livewire::test(StatsOverview::class)->assertSee('Réponse attendue sous 12 h')->assertDontSee('sous 2 h');
        $this->spa->update(['waiting_ttl_hours' => 1.5]);
        $this->assertSame('1 h 30', $this->spa->fresh()->waitingTtlLabel());
        $this->spa->update(['waiting_ttl_hours' => 0.5]);
        $this->assertSame('30 min', $this->spa->fresh()->waitingTtlLabel());
    }
}
