<?php

use App\Console\Commands\MonitorState;
use App\Domain\Billing\BillingSettings;
use Illuminate\Support\Facades\Schedule;

// Facturation désactivée : aucune tâche de facturation ni aucun rappel automatique ne s'exécute.
$billing = fn (): bool => app(BillingSettings::class)->enabled();

// Chaque minute : l'expiration suit l'heure limite annoncée au client. Verrou anti-chevauchement, expiré au plus tard après 5 min.
// Témoin lu par la surveillance : daté à chaque exécution réussie, il révèle une tâche bloquée même si le service tourne.
Schedule::command('hl:expire-waiting')->everyMinute()->withoutOverlapping(5)
    ->onSuccess(fn () => touch(storage_path(MonitorState::HEARTBEAT)));
Schedule::command('hl:complete-past')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('hl:cancellation-reminders')->hourly()->withoutOverlapping();
Schedule::command('hl:review-invitations')->dailyAt('10:00')->withoutOverlapping();
Schedule::command('hl:billing-drafts')->monthlyOn(1, '02:00')->withoutOverlapping()->when($billing);
Schedule::command('hl:billing-statements')->monthlyOn(1, '07:00')->withoutOverlapping()->when($billing);
Schedule::command('hl:billing-pdf-retry')->hourly()->withoutOverlapping()->when($billing);
Schedule::command('hl:billing-receipt-retry')->hourly()->withoutOverlapping()->when($billing);
Schedule::command('hl:billing-credit-note-retry')->hourly()->withoutOverlapping()->when($billing);
Schedule::command('hl:billing-reminders')->dailyAt('08:00')->timezone('Africa/Casablanca')->withoutOverlapping()->when($billing);
Schedule::command('hl:billing-correction-reminders')->dailyAt('08:00')->timezone('Africa/Casablanca')->withoutOverlapping()->when($billing);
Schedule::command('hl:commission-alerts')->dailyAt('08:00')->timezone('Africa/Casablanca')->withoutOverlapping()->when($billing);
Schedule::command('hl:notifications-retry --alert')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('hl:mail-quota --alert')->hourly()->withoutOverlapping();
Schedule::command('hl:demo-guard --alert')->dailyAt('06:00')->environments(['production']);
