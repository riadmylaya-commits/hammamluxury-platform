<?php

namespace Tests\Engine;

use App\Domain\Booking\BookingException;
use App\Domain\Booking\BookingService;
use App\Domain\Catalogue\Presentation;
use App\Livewire\Site\BookingFlow;
use App\Mail\BookingMail;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

/**
 * Le délai de réponse ne court que lorsque le service HammamLuxury (8 h – 21 h) et l'établissement sont ouverts en même temps.
 * Semaine de référence : lundi 1er juin 2026 … dimanche 7 juin 2026.
 */
class JointHoursDeadlineTest extends BookingFlowTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['hl.admin_hours' => [8, 21], 'hl.waiting_ttl_hours' => 2, 'hl.response_follows_spa_hours' => true, 'hl.referenced_lead_margin_minutes' => 30,
            'hl.last_minute' => ['response_minutes' => 30, 'margin_minutes' => 60, 'night_requests' => true]]);
        URL::defaults(['locale' => 'fr']);
        app()->setLocale('fr');
    }

    /** Horaires identiques du lundi au samedi (minutes depuis minuit), dimanche fermé. */
    private function hours(int $opens, int $closes, array $weekdays = [0, 1, 2, 3, 4, 5]): void
    {
        $this->spa->hours()->delete();
        foreach ($weekdays as $wd) {
            $this->spa->hours()->create(['weekday' => $wd, 'opens_min' => $opens, 'closes_min' => $closes]);
        }
    }

    private function close(string $from, string $to): void
    {
        DB::table('blocks')->insert(['spa_id' => $this->spa->id, 'scope' => 'spa', 'kind' => 'closed', 'start_at' => $from, 'end_at' => $to, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function until(string $from, ?int $minutes = null): string
    {
        return $this->bookings->waitingDeadline(CarbonImmutable::parse($from), $this->reload(), $minutes)->format('Y-m-d H:i');
    }

    public function test_the_two_hours_run_only_while_the_service_and_the_venue_are_both_open(): void
    {
        $this->hours(10 * 60, 20 * 60);
        foreach ([
            '2026-06-02 14:00' => ['2026-06-02 16:00', 'En journée : 2 h pleines'],
            '2026-06-02 08:10' => ['2026-06-02 12:00', 'Service ouvert, établissement fermé jusqu’à 10 h'],
            '2026-06-02 07:30' => ['2026-06-02 12:00', 'Avant l’ouverture du service'],
            '2026-06-01 19:30' => ['2026-06-02 11:30', '30 min avant la fermeture de l’établissement, 1 h 30 le lendemain'],
            '2026-06-01 20:30' => ['2026-06-02 12:00', 'Service ouvert, établissement déjà fermé'],
            '2026-06-01 23:00' => ['2026-06-02 12:00', 'Nuit'],
            '2026-06-02 02:00' => ['2026-06-02 12:00', 'Nuit, après minuit'],
            '2026-06-06 19:00' => ['2026-06-08 11:00', 'Samedi soir : 1 h le samedi, dimanche fermé, 1 h le lundi'],
            '2026-06-07 12:00' => ['2026-06-08 12:00', 'Jour de fermeture hebdomadaire'],
        ] as $from => [$until, $case]) {
            $this->assertSame($until, $this->until($from), "$case (demande à $from)");
        }
    }

    public function test_the_former_ten_o_clock_rule_only_holds_when_the_venue_opens_by_eight(): void
    {
        // Ancienne règle : une demande de nuit expirait à 10 h (ouverture du service à 8 h + 2 h), quel que soit l'établissement.
        $this->hours(7 * 60, 23 * 60);
        $this->assertSame('2026-06-02 10:00', $this->until('2026-06-01 23:00'), 'Établissement ouvert dès 7 h : 10 h, comme avant');
        $this->assertSame('2026-06-02 09:30', $this->until('2026-06-01 20:30'), 'Le service ferme à 21 h même si l’établissement reste ouvert');
        $this->hours(9 * 60, 22 * 60);
        $this->assertSame('2026-06-02 11:00', $this->until('2026-06-01 23:00'), 'Ouverture à 9 h : 11 h');
        $this->hours(9 * 60 + 30, 21 * 60 + 30);
        $this->assertSame('2026-06-02 11:30', $this->until('2026-06-01 23:00'), 'Ouverture à 9 h 30 : 11 h 30');
        $this->spa->hours()->delete();
        $this->assertSame('2026-06-02 10:00', $this->until('2026-06-01 23:00'), 'Sans horaires enregistrés : heures de service seules');
        config(['hl.response_follows_spa_hours' => false]);
        $this->hours(10 * 60, 20 * 60);
        $this->assertSame('2026-06-02 10:00', $this->until('2026-06-01 23:00'), 'Réglage désactivé : ancienne règle');
    }

    public function test_breaks_exceptional_closures_and_late_closing_are_respected(): void
    {
        // Fixture : mercredi 9 h – 14 h puis 16 h – 23 h.
        $this->assertSame('2026-06-03 17:00', $this->until('2026-06-03 13:00'), 'Pause de l’après-midi : 1 h avant, 1 h après');
        $this->close('2026-06-02 00:00:00', '2026-06-03 00:00:00');
        $this->assertSame('2026-06-03 11:00', $this->until('2026-06-01 23:00'), 'Fermeture exceptionnelle le mardi : report au mercredi');
        $this->assertSame('2026-06-03 10:00', $this->until('2026-06-01 20:00'), '1 h le lundi, mardi fermé, 1 h le mercredi');
        DB::table('blocks')->delete();
        $this->close('2026-06-02 12:00:00', '2026-06-02 15:00:00');
        $this->assertSame('2026-06-02 16:00', $this->until('2026-06-02 11:00'), 'Fermeture en cours de journée : le délai s’interrompt');
        // De nombreuses fermetures courtes (une par jour pendant un mois) : le calcul reste immédiat et exact.
        foreach (range(3, 30) as $d) {
            $this->close(sprintf('2026-06-%02d 12:00:00', $d), sprintf('2026-06-%02d 12:30:00', $d));
        }
        $this->assertSame('2026-06-02 16:00', $this->until('2026-06-02 11:00'));
        $this->assertSame('2026-06-04 12:45', $this->until('2026-06-04 10:15'), '30 minutes de fermeture au milieu du délai');
        DB::table('blocks')->delete();
        // Fermeture après minuit : la fin de soirée appartient encore à la veille.
        $this->hours(18 * 60, 26 * 60);
        $this->assertSame('2026-06-02 20:00', $this->until('2026-06-02 01:00'), 'Service fermé la nuit : rien ne court avant 18 h');
        config(['hl.admin_hours' => [0, 24]]);
        $this->assertSame('2026-06-02 19:00', $this->until('2026-06-02 01:00'), 'Service continu : 1 h jusqu’à 2 h, puis 1 h dès 18 h');
    }

    public function test_without_common_hours_no_deadline_exists_and_no_slot_is_offered(): void
    {
        // Fermeture exceptionnelle de quatre mois : aucune exception, le délai ne court qu'à la réouverture.
        $this->close('2026-05-01 00:00:00', '2026-09-01 00:00:00');
        $this->assertSame('2026-09-01 11:00', $this->until('2026-06-01 23:00'), 'Le délai reprend à la réouverture (mardi 1er septembre, 9 h)');
        $this->assertSame('2026-09-01 09:00', BookingService::responseOpensAt(CarbonImmutable::parse('2026-06-01 23:00'), $this->reload())->format('Y-m-d H:i'));
        // 30 minutes comptées le lundi soir, le reste à la réouverture : jamais pendant la fermeture.
        DB::table('blocks')->delete();
        $this->close('2026-06-01 20:30:00', '2026-09-01 00:00:00');
        $this->assertSame('2026-09-01 10:30', $this->until('2026-06-01 20:00'));
        $spa = $this->reload();
        $earliest = $this->bookings->earliestRequestStart($spa, CarbonImmutable::parse('2026-06-01 20:00'));
        $this->assertTrue($earliest->gte(CarbonImmutable::parse('2026-09-01 11:00')), 'Aucun soin proposable avant l’échéance et sa marge');

        // Établissement fermé sans fin connue : aucune échéance calculable, aucun créneau sur toute la période examinée.
        DB::table('blocks')->delete();
        $this->close('2026-05-01 00:00:00', '2030-01-01 00:00:00');
        $from = CarbonImmutable::parse('2026-06-01 20:59:30');
        $none = BookingService::noResponseBefore($from);
        $this->assertTrue($this->bookings->waitingDeadline($from, $this->reload())->equalTo($none), 'Pas de boucle, pas d’échéance pendant la fermeture');
        $this->assertTrue($this->bookings->earliestRequestStart($this->reload(), $from)->gt($from->addDays(BookingService::RESPONSE_HORIZON_DAYS)));
        $this->assertSame(9999, $this->bookings->earliestRequestStart($this->reload(), $from)->year, 'Même un rendez-vous dans plus d’un an reste indisponible');
        $this->assertTrue(BookingService::outsideServiceHours($from, $this->reload()));
    }

    public function test_without_common_hours_the_client_is_told_why_no_slot_is_offered(): void
    {
        // Établissement ouvert de 21 h 30 à 23 h 30 : jamais en même temps que le service HammamLuxury (8 h à 21 h).
        // Ouvert le seul jour demandé : le motif dépend bien des horaires de ce jour-là, pas du lendemain.
        $this->hours(21 * 60 + 30, 23 * 60 + 30, [CarbonImmutable::parse($this->day)->dayOfWeekIso - 1]);
        $this->travelTo(CarbonImmutable::parse($this->day)->subDays(5)->setTime(14, 0));
        foreach ([
            'fr' => 'Aucun créneau ne peut être proposé pour cette date, car les horaires de réponse de l’établissement et de HammamLuxury ne se chevauchent pas. Veuillez choisir une autre date.',
            'en' => 'No time slot can be offered for this date, because the reply hours of the venue and of HammamLuxury do not overlap. Please choose another date.',
            'es' => 'No se puede ofrecer ningún horario para esta fecha, porque los horarios de respuesta del establecimiento y de HammamLuxury no coinciden. Elija otra fecha.',
        ] as $locale => $message) {
            app()->setLocale($locale);
            Livewire::test(BookingFlow::class, ['spa' => $this->reload()])
                ->call('selectTreatment', $this->h->id)->call('next')->call('pickDate', $this->day)
                ->assertSet('slots', [])->assertSee($message)->assertDontSee(__('booking.no_slot_today'))->assertDontSee(__('ui.try_other'));
        }
        app()->setLocale('fr');
        // Horaires communs rétablis : le motif habituel reste celui des heures d'ouverture.
        $this->hours(9 * 60, 9 * 60 + 10, [0, 1, 2, 3, 4, 5, 6]);
        Livewire::test(BookingFlow::class, ['spa' => $this->reload()])
            ->call('selectTreatment', $this->h->id)->call('next')->call('pickDate', $this->day)
            ->assertSet('slots', [])->assertDontSee('ne se chevauchent pas');
        $this->travelBack();
    }

    public function test_moroccan_clock_changes_do_not_shift_the_deadline(): void
    {
        // Africa/Casablanca : 15/02/2026 à 3 h → 2 h (UTC+0), 22/03/2026 à 2 h → 3 h (UTC+1), 20/09/2026 à 2 h → 1 h (UTC+0).
        $this->assertSame('Africa/Casablanca', config('app.timezone'));
        $this->hours(10 * 60, 20 * 60, [0, 1, 2, 3, 4, 5, 6]);
        foreach (['2026-02-14' => '2026-02-15', '2026-03-21' => '2026-03-22', '2026-09-19' => '2026-09-20'] as $eve => $day) {
            $this->assertSame("$day 12:00", $this->until("$eve 23:00"), "Nuit du changement d’heure ($day) : ouverture à 10 h, échéance à 12 h");
            $this->assertSame("$day 11:30", $this->until("$eve 19:30"), '30 min la veille, 1 h 30 le lendemain');
            $this->assertSame("$day 10:00", BookingService::responseOpensAt(CarbonImmutable::parse("$day 01:30"), $this->reload())->format('Y-m-d H:i'));
        }
        // Établissement et service ouverts en continu : deux heures réelles s'écoulent, l'heure affichée suit l'horloge marocaine.
        config(['hl.admin_hours' => [0, 24]]);
        $this->hours(0, 1440, [0, 1, 2, 3, 4, 5, 6]);
        $spa = $this->reload();
        foreach (['2026-03-22 01:30' => '2026-03-22 04:30', '2026-02-15 01:30' => '2026-02-15 02:30', '2026-09-20 00:30' => '2026-09-20 01:30', '2026-06-10 01:30' => '2026-06-10 03:30'] as $at => $expected) {
            $from = CarbonImmutable::parse($at);
            $until = $this->bookings->waitingDeadline($from, $spa);
            $this->assertSame($expected, $until->format('Y-m-d H:i'), "Demande à $at");
            $this->assertSame(7200, $until->getTimestamp() - $from->getTimestamp(), 'Deux heures réelles exactement');
        }
    }

    public function test_it_tells_whether_the_delay_is_running_and_when_it_resumes(): void
    {
        $this->hours(10 * 60, 20 * 60);
        $spa = $this->reload();
        foreach (['2026-06-02 08:30' => '2026-06-02 10:00', '2026-06-02 20:30' => '2026-06-03 10:00', '2026-06-06 23:00' => '2026-06-08 10:00', '2026-06-02 12:00' => '2026-06-02 12:00'] as $at => $start) {
            $at = CarbonImmutable::parse($at);
            $this->assertSame($start, BookingService::responseOpensAt($at, $spa)->format('Y-m-d H:i'));
            $this->assertSame($start !== $at->format('Y-m-d H:i'), BookingService::outsideServiceHours($at, $spa));
        }
    }

    public function test_last_minute_and_appointments_never_start_before_the_deadline(): void
    {
        $this->hours(10 * 60, 20 * 60);
        $this->spa->update(['last_minute_enabled' => true]);
        $spa = $this->reload();
        $now = CarbonImmutable::parse('2026-06-02 09:00');
        $this->assertSame('2026-06-02 10:30', $this->bookings->lastMinuteDeadline($spa, $now)->format('Y-m-d H:i'), '30 min à partir de l’ouverture de l’établissement');
        $this->assertSame('2026-06-02 11:30', $this->bookings->earliestRequestStart($spa, $now)->format('Y-m-d H:i'), 'Premier soin possible : échéance + 1 h');
        [$until, $fast] = $this->bookings->requestDeadline($spa, CarbonImmutable::parse('2026-06-02 11:30'), $now);
        $this->assertSame(['2026-06-02 10:30', true], [$until->format('Y-m-d H:i'), $fast]);
        [$until, $fast] = $this->bookings->requestDeadline($spa, CarbonImmutable::parse('2026-06-02 13:00'), $now);
        $this->assertSame(['2026-06-02 12:00', false], [$until->format('Y-m-d H:i'), $fast], 'Créneau plus lointain : délai normal de 2 h');

        // Veille au soir, soin le lendemain matin : la réponse est attendue le soir même, avant la fermeture.
        $evening = CarbonImmutable::parse('2026-06-01 19:15');
        [$until, $fast] = $this->bookings->requestDeadline($spa, CarbonImmutable::parse('2026-06-02 10:00'), $evening);
        $this->assertSame(['2026-06-01 19:45', true], [$until->format('Y-m-d H:i'), $fast]);

        // Quel que soit l'instant de la demande, un soin proposé commence après l'échéance, marge comprise.
        foreach (['2026-06-01 19:50', '2026-06-01 23:00', '2026-06-02 07:00', '2026-06-02 09:59', '2026-06-06 19:40', '2026-06-07 15:00'] as $at) {
            $at = CarbonImmutable::parse($at);
            $earliest = $this->bookings->earliestRequestStart($spa, $at);
            foreach ([0, 45, 180, 1440] as $later) {
                $start = $earliest->addMinutes($later);
                [$until] = $this->bookings->requestDeadline($spa, $start, $at);
                $this->assertTrue($until->lte($start->subMinutes(30)), "Demande $at, soin $start : expiration $until au moins 30 min avant");
            }
            // Saisie hors parcours public pour un soin plus proche : jamais en attente après le début du soin.
            [$until] = $this->bookings->requestDeadline($spa, $earliest->subMinutes(61), $at);
            $this->assertTrue($until->lte($earliest->subMinutes(61)));
        }

        // Sans l'option, aucune échéance raccourcie.
        $this->spa->update(['last_minute_enabled' => false]);
        $this->assertSame('2026-06-02 12:30', $this->bookings->earliestRequestStart($this->reload(), $now)->format('Y-m-d H:i'));
    }

    public function test_the_exact_expiry_time_is_shown_before_the_request_is_sent_and_matches_the_booking(): void
    {
        $this->hours(10 * 60, 20 * 60, [0, 1, 2, 3, 4, 5, 6]);
        $day = CarbonImmutable::parse($this->day);
        foreach ([
            [$day->subDays(2)->setTime(14, 0), $day->subDays(2)->setTime(16, 0), false],
            [$day->subDays(2)->setTime(19, 30), $day->subDay()->setTime(11, 30), false],
            [$day->subDays(2)->setTime(23, 0), $day->subDay()->setTime(12, 0), true],
            [$day->subDays(2)->setTime(8, 30), $day->subDays(2)->setTime(12, 0), true],
        ] as $i => [$now, $deadline, $off]) {
            $this->travelTo($now);
            $shown = Presentation::dateTime($deadline, true);
            $c = Livewire::test(BookingFlow::class, ['spa' => $this->reload()])
                ->call('selectTreatment', $this->h->id)->call('next')->call('pickDate', $this->day)->call('pickTime', '16:00')->call('next')
                ->assertSet('step', 3)->assertSee($shown);
            $off
                ? $c->assertSee('en dehors des horaires de réponse')->assertSee(Presentation::dateTime($now->hour < 10 ? $now->setTime(10, 0) : $now->addDay()->setTime(10, 0), true))
                : $c->assertSee('Réponse au plus tard le')->assertDontSee('en dehors des horaires de réponse');
            $b = $this->submit($this->intent('16:00', ['treatment' => $this->h->id, 'party' => 1], ['email' => "c$i@example.test"]))['booking'];
            $this->assertSame($deadline->format('Y-m-d H:i'), $b->expires_at->format('Y-m-d H:i'), 'Échéance enregistrée = échéance annoncée');
            $this->assertStringContainsString($shown, html_entity_decode((new BookingMail($b, 'created', 'partner'))->render()), 'E-mail de l’établissement');
        }
        $this->travelBack();
    }

    public function test_last_minute_requests_show_thirty_minutes_and_the_exact_time(): void
    {
        $this->hours(10 * 60, 20 * 60, [0, 1, 2, 3, 4, 5, 6]);
        $this->spa->update(['last_minute_enabled' => true]);
        $day = CarbonImmutable::parse($this->day);
        // Pendant les horaires communs : 30 minutes, heure exacte.
        $this->travelTo($day->setTime(13, 0));
        Livewire::test(BookingFlow::class, ['spa' => $this->reload()])
            ->call('selectTreatment', $this->h->id)->call('next')->call('pickDate', $this->day)->call('pickTime', '15:00')->call('next')
            ->assertSet('step', 3)->assertSee('Dernière minute')->assertSee('sous 30 minutes')->assertSee('13h30')->assertSet('shownDeadline', $day->format('Y-m-d').' 13:30');
        $b = $this->submit($this->intent('15:00', ['treatment' => $this->h->id, 'party' => 1], ['email' => 'lm@example.test']))['booking'];
        $this->assertSame('13:30', $b->expires_at->format('H:i'));
        // Avant l'ouverture de l'établissement : les 30 minutes partent de 10 h.
        $this->travelTo($day->setTime(8, 30));
        Livewire::test(BookingFlow::class, ['spa' => $this->reload()])
            ->call('selectTreatment', $this->h->id)->call('next')->call('pickDate', $this->day)->call('pickTime', '11:30')->call('next')
            ->assertSet('step', 3)->assertSee('Dernière minute')->assertSee(Presentation::dateTime($day->setTime(10, 30)))->assertSet('shownDeadline', $day->format('Y-m-d').' 10:30');
        $this->travelBack();
    }

    public function test_the_deadline_is_recomputed_when_the_page_stayed_open_before_sending(): void
    {
        $this->hours(10 * 60, 20 * 60, [0, 1, 2, 3, 4, 5, 6]);
        $day = CarbonImmutable::parse($this->day);
        $this->travelTo($day->subDays(2)->setTime(14, 0));
        $c = Livewire::test(BookingFlow::class, ['spa' => $this->reload()])
            ->call('selectTreatment', $this->h->id)->call('next')->call('pickDate', $this->day)->call('pickTime', '16:00')->call('next')
            ->assertSet('step', 3)->assertSet('shownDeadline', $day->subDays(2)->format('Y-m-d').' 16:00')
            ->set('first_name', 'Lina')->set('last_name', 'Test')->set('email', 'lina@example.test')->set('phoneCountry', 'MA')->set('phone', '0612345678')->set('terms', true);
        $n = Booking::count();

        // Sept minutes plus tard, sans rafraîchissement : l'envoi est retenu et la nouvelle échéance annoncée.
        $this->travelTo($day->subDays(2)->setTime(14, 7));
        $c->call('submit')->assertNoRedirect()->assertSee('a changé pendant que la page était ouverte')
            ->assertSee(Presentation::dateTime($day->subDays(2)->setTime(16, 7), true))->assertSet('shownDeadline', $day->subDays(2)->format('Y-m-d').' 16:07');
        $this->assertSame($n, Booking::count(), 'Aucune demande enregistrée avec une échéance non annoncée');

        // Le client renvoie : la demande part avec l'échéance désormais affichée.
        $c->call('submit')->assertRedirect();
        $this->assertSame('16:07', Booking::latest('id')->first()->expires_at->format('H:i'));

        // Rafraîchissement automatique (toutes les 60 s) : l'échéance affichée suit l'heure, l'envoi passe du premier coup.
        $this->travelTo($day->subDays(2)->setTime(14, 20));
        $c = Livewire::test(BookingFlow::class, ['spa' => $this->reload()])
            ->call('selectTreatment', $this->h->id)->call('next')->call('pickDate', $this->day)->call('pickTime', '12:00')->call('next')
            ->set('first_name', 'Lina')->set('last_name', 'Test')->set('email', 'lina2@example.test')->set('phoneCountry', 'MA')->set('phone', '0612345678')->set('terms', true);
        $this->travelTo($day->subDays(2)->setTime(14, 25));
        $c->call('$refresh')->assertSet('shownDeadline', $day->subDays(2)->format('Y-m-d').' 16:25')->call('submit')->assertRedirect();
        $this->travelBack();
    }

    public function test_a_request_made_impossible_while_the_form_is_open_is_refused_without_any_date_or_booking(): void
    {
        $day = CarbonImmutable::parse($this->day);
        $fill = fn ($c, string $mail) => $c->set('first_name', 'Lina')->set('last_name', 'Test')->set('email', $mail)->set('phoneCountry', 'MA')->set('phone', '0612345678')->set('terms', true);
        $open = function (string $mail) use ($day, $fill) {
            DB::table('blocks')->delete();
            $this->hours(10 * 60, 20 * 60, [0, 1, 2, 3, 4, 5, 6]);
            $this->travelTo($day->subDays(2)->setTime(14, 0));

            return $fill(Livewire::test(BookingFlow::class, ['spa' => $this->reload()])
                ->call('selectTreatment', $this->h->id)->call('next')->call('pickDate', $this->day)->call('pickTime', '16:00')->call('next')
                ->assertSet('step', 3)->assertSet('shownDeadline', $day->subDays(2)->format('Y-m-d').' 16:00'), $mail);
        };
        $n = Booking::count();
        $refused = function ($c) use ($n): void {
            $c->call('submit')->assertNoRedirect()->assertSet('step', 2)->assertSet('time', '')->assertSee(__('ui.slot_gone'))
                ->assertDontSee('9999')->assertDontSee('a changé pendant que la page était ouverte')->assertDontSee('au plus tard');
            $this->assertSame($n, Booking::count(), 'Aucune réservation créée');
            $this->assertSame(0, DB::table('allocations')->where('status', 'held')->count());
        };

        // 1. Fermeture exceptionnelle ajoutée : la réponse ne pourrait plus arriver avant le rendez-vous.
        $c = $open('a@example.test');
        $this->close($day->subDays(2)->format('Y-m-d').' 14:01:00', $day->format('Y-m-d').' 15:00:00');
        $this->travelTo($day->subDays(2)->setTime(14, 3));
        $refused($c);

        // 2. Horaires modifiés : plus aucune heure commune avec HammamLuxury.
        $c = $open('b@example.test');
        $this->hours(21 * 60 + 30, 23 * 60 + 30, [0, 1, 2, 3, 4, 5, 6]);
        $this->travelTo($day->subDays(2)->setTime(14, 3));
        $refused($c);

        // 3. Établissement fermé sans fin connue.
        $c = $open('c@example.test');
        $this->close($day->subDays(2)->format('Y-m-d').' 14:01:00', '2030-01-01 00:00:00');
        $this->travelTo($day->subDays(2)->setTime(14, 3));
        $refused($c);
        // Nouvelle intention sur la même fiche : indisponibilité (409), sans durée annoncée.
        try {
            $this->bookings->prepare($this->reload(), ['treatment' => $this->h->id, 'party' => 1, 'date' => $this->day, 'time' => '16:00']);
            $this->fail('Intention acceptée sans heures communes');
        } catch (BookingException $e) {
            $this->assertSame(['unavailable', 409, __('booking.no_common_hours')], [$e->reason, $e->status, $e->getMessage()]);
        }
        $this->travelBack();
    }
}
