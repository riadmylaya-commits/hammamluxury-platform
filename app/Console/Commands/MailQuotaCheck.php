<?php

namespace App\Console\Commands;

use App\Domain\Messaging\MailQuota;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class MailQuotaCheck extends Command
{
    protected $signature = 'hl:mail-quota {--alert : Alerte e-mail une seule fois par période quand le seuil est atteint}';

    protected $description = 'Compare les e-mails envoyés aux plafonds du service d\'envoi et alerte avant leur dépassement';

    public function handle(): int
    {
        $usage = MailQuota::usage();
        if (! $usage) {
            $this->info('Aucun plafond configuré (HL_MAIL_DAILY_QUOTA, HL_MAIL_MONTHLY_QUOTA).');

            return self::SUCCESS;
        }
        $status = self::SUCCESS;
        foreach ($usage as $period => $u) {
            $label = $period === 'daily' ? 'aujourd’hui' : 'ce mois-ci';
            $this->line("E-mails envoyés {$label} : {$u['sent']} / {$u['limit']} ({$u['percent']} %)");
            if (! $u['warn']) {
                continue;
            }
            $status = self::FAILURE;
            if (! $this->option('alert')) {
                continue;
            }
            // Une alerte par seuil franchi (80, 90, 100 %) et par période ; seul le plus haut seuil atteint est annoncé.
            $stamp = now()->format($period === 'daily' ? 'Y-m-d' : 'Y-m');
            $new = collect(MailQuota::thresholds())->filter(fn (int $t) => $t <= $u['level'])
                ->filter(fn (int $t) => Cache::add("hl:mail-quota:$period:$stamp:$t", 1, now()->addDays(32)));
            if ($new->isEmpty()) {
                continue;
            }
            $reserve = (int) config('hl.mail_quota.reserve_percent');
            $this->call('hl:alert', [
                'subject' => $u['reached']
                    ? "[HL] Plafond d'envoi atteint : {$u['sent']} / {$u['limit']} e-mails {$label}"
                    : "[HL] Plafond d'envoi : {$u['level']} % atteints ({$u['sent']} / {$u['limit']} e-mails {$label})",
                'body' => "Seuil de {$u['level']} % du plafond du service d'envoi atteint.\n"
                    .($u['reserved'] ? "Depuis {$reserve} %, les e-mails non prioritaires (invitation à l'avis, renvoi du lien de suivi) attendent ; les e-mails de réservation continuent de partir.\n" : '')
                    .($u['reached'] ? "Au-delà du plafond, le service d'envoi peut refuser les e-mails de réservation : ils sont repris automatiquement, puis signalés dans « E-mails non distribués ».\n" : '')
                    .'Aucune offre payante n’est souscrite automatiquement : décision à prendre par écrit.',
            ]);
        }

        return $status;
    }
}
