<?php

namespace App\Domain\Messaging;

use App\Models\BillingNotification;
use App\Models\BookingNotification;

/**
 * Suivi des envois par rapport aux plafonds du service d'envoi (hl.mail_quota ; 0 = plafond non suivi).
 * Compte les e-mails de réservation et de facturation effectivement remis ; les alertes techniques ne sont pas comptées.
 */
class MailQuota
{
    /** @return array<string, array{sent: int, limit: int, percent: int, warn: bool}> */
    public static function usage(): array
    {
        $usage = [];
        foreach (['daily' => now()->startOfDay(), 'monthly' => now()->startOfMonth()] as $period => $since) {
            $limit = (int) config("hl.mail_quota.$period");
            if ($limit <= 0) {
                continue;
            }
            $sent = BookingNotification::where('sent_at', '>=', $since)->count() + BillingNotification::where('sent_at', '>=', $since)->count();
            $percent = (int) floor($sent * 100 / $limit);
            $usage[$period] = ['sent' => $sent, 'limit' => $limit, 'percent' => $percent, 'warn' => $percent >= (int) config('hl.mail_quota.warn_percent')];
        }

        return $usage;
    }
}
