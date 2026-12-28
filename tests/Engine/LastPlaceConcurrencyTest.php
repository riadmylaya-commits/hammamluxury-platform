<?php

namespace Tests\Engine;

use App\Models\Allocation;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Symfony\Component\Process\Process;

/**
 * Contrôle F4 : deux demandes réellement simultanées (deux processus PHP distincts) pour la dernière place.
 * Capacité automatique (réservation confirmée d'emblée) et demande en attente de réponse (mode du lancement) :
 * dans les deux cas, exactement une demande est enregistrée, l'autre est refusée pour indisponibilité.
 */
class LastPlaceConcurrencyTest extends EngineTestCase
{
    use DatabaseTruncation;

    /** Référentiels remplis par les migrations : jamais tronqués. */
    protected array $exceptTables = ['cities', 'categories', 'amenities'];

    /** Les données doivent être visibles des autres connexions : pas de transaction englobante. */
    public function refreshDatabase(): void {}

    protected function setUp(): void
    {
        parent::setUp();
        $this->spa('hl-test-derniere-place', 'HL TEST Dernière place');
        $h = $this->type('hammam', 'Hammam');
        $m = $this->type('massage', 'Cabine de massage', 'unit');
        $this->resource($h, 'Hammam', 6);
        $this->resource($m, 'Cabine 1', 1);
        $this->resource($m, 'Cabine 2', 1);
        $this->treatment('hammam', 'Hammam', [['type' => 'hammam', 'duration' => 45]], 6, ['price_solo' => 150]);
        $this->treatment('massage', 'Massage', [['type' => 'massage', 'duration' => 60]], 4, ['price_solo' => 400]);
    }

    /** Les lignes validées par les processus fils survivraient aux autres tests : on nettoie. */
    protected function tearDown(): void
    {
        $this->truncateTablesForAllConnections();
        parent::tearDown();
    }

    /** Lance deux processus au même instant ; renvoie leurs résultats et l'écart de démarrage en millisecondes. */
    private function raceOfTwo(string $time, string $treatment, string $status): array
    {
        $procs = [];
        $started = [];
        foreach (['A', 'B'] as $name) {
            $p = new Process([PHP_BINARY, 'artisan', 'hl:book', $this->spa->slug, "{$this->day} $time", $treatment, '--party=1', "--status=$status", "--name=Client$name", "--email=client$name@example.test"], base_path(), [
                'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mariadb', 'DB_DATABASE' => env('DB_DATABASE'), 'DB_USERNAME' => env('DB_USERNAME'), 'DB_PASSWORD' => env('DB_PASSWORD'),
                'CACHE_STORE' => 'array', 'MAIL_MAILER' => 'array', 'QUEUE_CONNECTION' => 'sync',
            ]);
            $p->setTimeout(60)->start();
            $started[] = microtime(true);
            $procs[] = $p;
        }
        $out = [];
        foreach ($procs as $p) {
            $p->wait();
            $decoded = json_decode(trim($p->getOutput()), true);
            $this->assertIsArray($decoded, 'Sortie processus invalide : '.$p->getOutput().$p->getErrorOutput());
            $out[] = $decoded;
        }

        return [$out, (int) round(($started[1] - $started[0]) * 1000)];
    }

    private function assertExactlyOneWins(array $res, string $status, int $expectedBookings, string $label): void
    {
        $this->assertCount(1, array_filter($res, fn ($r) => $r['ok']), "$label : exactement une demande acceptée — ".json_encode($res));
        $refused = array_values(array_filter($res, fn ($r) => ! $r['ok']));
        $this->assertCount(1, $refused, "$label : exactement une demande refusée");
        $this->assertSame('unavailable', $refused[0]['reason'], "$label : refus motivé par la capacité — ".$refused[0]['message']);
        $this->assertSame($expectedBookings, Booking::where('spa_id', $this->spa->id)->count(), "$label : la demande refusée n'est pas enregistrée");
        $this->assertSame(1, Booking::where('spa_id', $this->spa->id)->where('status', $status)->whereIn('email', ['clientA@example.test', 'clientB@example.test'])->count());
    }

    /** Ressource unitaire : une cabine sur deux déjà prise, deux clients demandent la dernière au même instant. */
    public function test_automatic_capacity_last_cabin_two_simultaneous_requests_one_wins(): void
    {
        $this->book('Cabine 1 déjà prise', '16:00', [['massage', 1]], true);
        [$res] = $this->raceOfTwo('16:00', 'massage', 'confirmed');
        $this->assertExactlyOneWins($res, 'confirmed', 2, 'Dernière cabine, capacité automatique');
        $this->assertSame(2, Allocation::where('spa_id', $this->spa->id)->where('status', 'active')->count(), 'Deux cabines, deux occupations, aucune en double');
    }

    /** Ressource collective : cinq places sur six déjà prises, deux clients demandent la sixième au même instant. */
    public function test_automatic_capacity_last_pool_seat_two_simultaneous_requests_one_wins(): void
    {
        $this->book('5 places déjà prises', '10:00', [['hammam', 5]], true);
        [$res] = $this->raceOfTwo('10:00', 'hammam', 'confirmed');
        $this->assertExactlyOneWins($res, 'confirmed', 2, 'Dernière place du hammam, capacité automatique');
        $free = $this->engine->freeCapacity($this->spa->fresh(), $this->at('10:00'), $this->at('10:45'));
        $this->assertSame(0, $free['hammam'], 'Hammam complet, jamais dépassé');
        $this->assertSame(6, (int) Booking::where('spa_id', $this->spa->id)->sum('party'));
    }

    /** Mode retenu pour le lancement : demandes en attente de la réponse de l'établissement. Même protection, statut inchangé. */
    public function test_manual_confirmation_last_cabin_two_simultaneous_requests_one_wins(): void
    {
        $this->book('Cabine 1 déjà prise', '16:00', [['massage', 1]], true);
        [$res] = $this->raceOfTwo('16:00', 'massage', 'waiting');
        $this->assertExactlyOneWins($res, 'waiting', 2, 'Dernière cabine, confirmation manuelle');
        $this->assertSame(0, Booking::where('spa_id', $this->spa->id)->where('status', 'confirmed')->whereIn('email', ['clientA@example.test', 'clientB@example.test'])->count(), 'Aucune confirmation automatique en mode manuel');
    }

    /** Répétition : dix courses successives sur dix créneaux, pour écarter un succès dû à l'ordre de démarrage. */
    public function test_automatic_capacity_last_cabin_ten_successive_races(): void
    {
        $gaps = [];
        foreach (range(0, 9) as $i) {
            $day = CarbonImmutable::parse($this->day)->addWeeks($i)->format('Y-m-d');
            $this->book("Cabine 1 déjà prise (course $i)", '16:00', [['massage', 1]], true, 'confirmed', $day);
            $keep = $this->day;
            $this->day = $day;
            [$res, $gap] = $this->raceOfTwo('16:00', 'massage', 'confirmed');
            $this->day = $keep;
            $gaps[] = $gap;
            $this->assertCount(1, array_filter($res, fn ($r) => $r['ok']), "Course $i : exactement une demande acceptée — ".json_encode($res));
        }
        $this->assertSame(20, Booking::where('spa_id', $this->spa->id)->count(), '10 occupations préalables + 10 gagnants, aucun doublon');
        $this->assertLessThan(200, max($gaps), 'Les deux processus démarrent à moins de 200 ms d’écart : '.json_encode($gaps));
        fwrite(STDERR, "\nF4 écarts de démarrage (ms) : ".json_encode($gaps)."\n");
    }
}
