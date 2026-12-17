<?php

namespace App\Domain\Messaging;

use App\Jobs\SendBookingRecovery;
use App\Models\BillingNotification;
use App\Models\BookingEvent;
use App\Models\BookingMessage;
use App\Models\BookingNotification;

/**
 * Suivi des envois par rapport aux plafonds du service d'envoi (hl.mail_quota ; 0 = plafond non suivi).
 * Compte les e-mails de réservation, de facturation et de renvoi du lien de suivi effectivement remis ; les alertes techniques ne sont pas comptées.
 */
class MailQuota
{
    /** @return array<string, array{sent: int, limit: int, percent: int, level: int, warn: bool, reserved: bool, reached: bool}> */
    public static function usage(): array
    {
        $usage = [];
        foreach (['daily' => now()->startOfDay(), 'monthly' => now()->startOfMonth()] as $period => $since) {
            $limit = (int) config("hl.mail_quota.$period");
            if ($limit <= 0) {
                continue;
            }
            $sent = BookingNotification::where('sent_at', '>=', $since)->count() + BillingNotification::where('sent_at', '>=', $since)->count()
                + BookingEvent::where('type', SendBookingRecovery::EVENT)->whereNotNull('payload')->where('created_at', '>=', $since)->count()
                + BookingMessage::where('notified_at', '>=', $since)->count();
            $percent = (int) floor($sent * 100 / $limit);
            $level = collect(self::thresholds())->filter(fn (int $t) => $percent >= $t)->max() ?? 0;
            $usage[$period] = ['sent' => $sent, 'limit' => $limit, 'percent' => $percent, 'level' => $level, 'warn' => $level > 0,
                'reserved' => $percent >= (int) config('hl.mail_quota.reserve_percent'), 'reached' => $sent >= $limit];
        }

        return $usage;
    }

    /** Seuils d'alerte croissants, en pourcentage du plafond (80, 90 et 100 par défaut). */
    public static function thresholds(): array
    {
        $t = array_values(array_unique(array_filter(array_map('intval', (array) config('hl.mail_quota.warn_percents')), fn (int $v) => $v > 0)));
        sort($t);

        return $t;
    }

    /** Vrai dès que la réserve est entamée sur une période : les e-mails non prioritaires attendent. */
    public static function reserved(): bool
    {
        return collect(self::usage())->contains(fn (array $u) => $u['reserved']);
    }
}
