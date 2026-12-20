<?php

namespace App\Console\Commands;

use App\Domain\Booking\BookingException;
use App\Domain\Booking\BookingService;
use App\Models\Partner;
use App\Models\Spa;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Jeu de données fictif pour les essais de charge : N établissements publiés, chacun avec ses ressources, ses soins
 * et des réservations créées par le moteur de capacité. Refusé hors d'une base isolée dont le nom finit par « _charge ».
 */
class LoadSeed extends Command
{
    public const DATABASE_SUFFIX = '_charge';

    protected $signature = 'hl:load-seed {--spas=20 : nombre d\'établissements fictifs} {--bookings=30 : réservations par établissement}';

    protected $description = 'Peuple une base isolée (*_charge) avec des établissements et des réservations fictifs pour les essais de charge';

    public function handle(BookingService $bookings, DemoSeeder $demo): int
    {
        $database = (string) DB::connection()->getDatabaseName();
        if (! app()->environment(['local', 'testing']) || ! str_ends_with($database, self::DATABASE_SUFFIX)) {
            $this->error('Refusé : environnement « '.app()->environment()." », base « $database ». Cette commande ne s'exécute que sur une base isolée dont le nom finit par ".self::DATABASE_SUFFIX.'.');

            return self::FAILURE;
        }
        // Aucun e-mail ne part et rien n'attend dans une file : les notifications sont rendues puis jetées.
        config(['mail.default' => 'array', 'queue.default' => 'sync']);

        $areas = ['Médina', 'Guéliz', 'Hivernage', 'Palmeraie', 'Kasbah', 'Mellah'];
        $password = Hash::make('charge-'.bin2hex(random_bytes(8)));
        $made = 0;
        $refused = 0;
        foreach (range(1, max(1, (int) $this->option('spas'))) as $i) {
            $slug = sprintf('charge-%04d', $i);
            if ($existing = Spa::where('slug', $slug)->first()) {
                // Déjà créé par un palier précédent : on complète seulement ses réservations.
                $made += $this->book($bookings, $existing, (int) $this->option('bookings'), $refused);

                continue;
            }
            $user = User::updateOrCreate(['email' => "$slug@charge.test"], ['name' => "Charge $i", 'role' => 'partner', 'password' => $password, 'email_verified_at' => now()]);
            $partner = Partner::updateOrCreate(['user_id' => $user->id], ['company_name' => "Établissement de charge $i", 'status' => 'approved']);
            $area = $areas[$i % count($areas)];
            $spa = $demo->spa($partner, [
                'slug' => $slug, 'name' => "Hammam de charge $i", 'category' => $i % 3 ? 'hammam' : 'spa', 'city' => 'Marrakech', 'area' => $area,
                'address' => "Adresse fictive $i, $area, Marrakech", 'phone' => '+212500000000',
                'description_fr' => 'Établissement fictif créé pour les essais de charge.', 'description_en' => 'Fictitious venue created for load tests.',
                'features' => $i % 2 ? ['couple', 'the-offert'] : ['parking', 'piscine'], 'rating' => 4 + ($i % 10) / 10, 'reviews_count' => $i,
            ], array_map(fn ($day) => [$day, 540, 1320], range(0, 6)), [
                ['hammam', 'Hammam', 'Hammam', 'pool', 'room', [['Hammam', 8, 1, 8]]],
                ['massage', 'Cabine de massage', 'Massage cabin', 'unit', 'room', [['Cabine 1', 1, 1, 1], ['Cabine 2', 1, 1, 1], ['Cabine duo', 2, 1, 2]]],
            ], [
                ['hammam', 'hammam', 'Hammam traditionnel', 'Traditional hammam', null, null, 150 + $i % 7 * 10, 280, null, 1, 6, [['hammam', 45]], []],
                ['massage', 'massage', 'Massage relaxant', 'Relaxing massage', null, null, 400, 750, null, 1, 2, [['massage', 60]], [['Huiles chaudes', 'Hot oils', 80, 0, true, 1]]],
                ['hammam-massage', 'ritual', 'Hammam + Massage', 'Hammam + Massage', null, null, 650, 1200, null, 1, 2, [['hammam', 45], ['massage', 60]], []],
            ]);
            $made += $this->book($bookings, $spa, (int) $this->option('bookings'), $refused);
            $this->line("$slug : prêt");
        }
        $this->info(Spa::count()." établissements, $made réservations créées, $refused créneaux refusés par le moteur (complets).");

        return self::SUCCESS;
    }

    /** Réservations réparties sur les trente prochains jours ; un créneau complet est compté, pas forcé. */
    private function book(BookingService $bookings, Spa $spa, int $count, int &$refused): int
    {
        $made = 0;
        $treatments = ['hammam', 'massage', 'hammam-massage'];
        $day = CarbonImmutable::now(config('hl.timezone'))->startOfDay()->addDays(2);
        for ($n = $spa->bookings()->count(); $n < $count; $n++) {
            $start = $day->addDays($n % 30)->setTime(10 + ($n * 7) % 9, ($n % 2) * 30);
            try {
                $bookings->book($spa, $start, [['treatment' => $treatments[$n % 3], 'party' => 1 + $n % 2, 'extras' => []]],
                    ['first_name' => 'Client', 'last_name' => "Charge $n", 'email' => "client$n@charge.test", 'phone' => ''], $n % 4 ? 'confirmed' : 'waiting');
                $made++;
            } catch (BookingException) {
                $refused++;
            }
        }

        return $made;
    }
}
