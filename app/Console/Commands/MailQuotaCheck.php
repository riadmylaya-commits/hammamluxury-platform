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
            $key = 'hl:mail-quota:'.$period.':'.now()->format($period === 'daily' ? 'Y-m-d' : 'Y-m');
            if ($this->option('alert') && Cache::add($key, 1, now()->addDays(32))) {
                $this->call('hl:alert', [
                    'subject' => "[HL] Plafond d'envoi bientôt atteint : {$u['sent']} / {$u['limit']} e-mails {$label}",
                    'body' => "Le seuil d'alerte de ".config('hl.mail_quota.warn_percent')." % du plafond du service d'envoi est atteint.\n"
                        ."Au-delà du plafond, les e-mails de réservation seraient refusés puis repris automatiquement plus tard.\n"
                        .'Aucune offre payante n’est souscrite automatiquement : décision à prendre par écrit.',
                ]);
            }
        }

        return $status;
    }
}
