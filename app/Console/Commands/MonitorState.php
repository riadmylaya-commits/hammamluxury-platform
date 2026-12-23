<?php

namespace App\Console\Commands;

use App\Domain\Billing\BillingSettings;
use App\Jobs\SendBookingNotification;
use App\Models\BillingNotification;
use App\Models\Booking;
use App\Models\BookingNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Queue;

/** État lu par la surveillance du serveur (hl-monitor.sh) : une ligne « clé=valeur » par indicateur, aucune donnée personnelle. */
class MonitorState extends Command
{
    public const HEARTBEAT = 'framework/hl-expire-waiting.heartbeat';

    protected $signature = 'hl:monitor-state';

    protected $description = 'Indicateurs de surveillance : tâche d\'expiration, demandes en retard, file d\'envoi, notifications non envoyées, facturation et commissions';

    public function handle(BillingSettings $billing): int
    {
        $heartbeat = storage_path(self::HEARTBEAT);
        $billingOn = $billing->enabled();
        $count = fn (callable $scope) => BookingNotification::where($scope)->count() + ($billingOn ? BillingNotification::where($scope)->count() : 0);
        // Retenu volontairement par la réserve du plafond d'envoi : repris seul, ce n'est pas une panne.
        // Au-delà du nombre maximal de tentatives, la reprise automatique ne le relance plus : il compte alors comme bloqué.
        $held = fn ($q) => $q->where('status', 'planned')->where('error', SendBookingNotification::DEFERRED)
            ->where('attempts', '<', BookingNotification::MAX_ATTEMPTS);
        $stuck = $count(fn ($q) => $q->whereIn('status', ['planned', 'queued'])->where('created_at', '<', now()->subMinutes(15))
            ->whereNot(fn ($q) => $held($q->whereNotNull('error'))));
        $failed = $count(fn ($q) => $q->where('status', 'failed')->whereNull('alerted_at'));

        foreach ([
            'scheduler_age_sec' => is_file($heartbeat) ? time() - filemtime($heartbeat) : -1,
            'waiting_overdue' => Booking::where('status', 'waiting')->where('expires_at', '<', now()->subMinutes(5))->count(),
            'queue_size' => Queue::size(),
            'notifications_stuck' => $stuck,
            'notifications_failed' => $failed,
            'notifications_held' => BookingNotification::where($held)->count(),
            'notifications_unsent' => $stuck + $failed, // lu par les versions antérieures de hl-monitor.sh
            'billing_enabled' => (int) $billingOn,
            'commission_on_fees' => (int) config('hl.commission_on_fees'),
            'commission_bookings_24h' => Booking::whereBetween('created_at', [now()->subDay(), now()])->where('commission_amount', '>', 0)->count(),
        ] as $key => $value) {
            $this->line("{$key}={$value}");
        }

        return self::SUCCESS;
    }
}
