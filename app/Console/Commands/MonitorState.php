<?php

namespace App\Console\Commands;

use App\Domain\Billing\BillingSettings;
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
        $unsent = fn (string $model) => $model::where(fn ($q) => $q
            ->where(fn ($q) => $q->whereIn('status', ['planned', 'queued'])->where('created_at', '<', now()->subMinutes(15)))
            ->orWhere(fn ($q) => $q->where('status', 'failed')->whereNull('alerted_at')))->count();

        foreach ([
            'scheduler_age_sec' => is_file($heartbeat) ? time() - filemtime($heartbeat) : -1,
            'waiting_overdue' => Booking::where('status', 'waiting')->where('expires_at', '<', now()->subMinutes(5))->count(),
            'queue_size' => Queue::size(),
            'notifications_unsent' => $unsent(BookingNotification::class) + ($billing->enabled() ? $unsent(BillingNotification::class) : 0),
            'billing_enabled' => (int) $billing->enabled(),
            'commission_on_fees' => (int) config('hl.commission_on_fees'),
            'commission_bookings_24h' => Booking::whereBetween('created_at', [now()->subDay(), now()])->where('commission_amount', '>', 0)->count(),
        ] as $key => $value) {
            $this->line("{$key}={$value}");
        }

        return self::SUCCESS;
    }
}
