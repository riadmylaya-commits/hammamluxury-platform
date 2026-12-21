<?php

namespace Tests\Engine;

use App\Domain\Booking\BookingService;
use App\Domain\Catalogue\Presentation;
use App\Livewire\Site\BookingFlow;
use App\Mail\BookingMail;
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

    public function test_a_request_always_expires_even_if_the_venue_never_opens(): void
    {
        $this->close('2026-05-01 00:00:00', '2026-09-01 00:00:00');
        $this->assertSame('2026-06-02 10:00', $this->until('2026-06-01 23:00'), 'Établissement fermé tout le mois : heures de service seules');
        $this->assertSame('2026-06-02 09:59', $this->until('2026-06-01 20:59:30'), 'Dernière minute avant la fermeture : pas de boucle');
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
}
