<?php

namespace Tests\Engine;

use App\Models\BillingSetting;
use Illuminate\Console\Scheduling\Schedule;

class BillingScheduleGateTest extends EngineTestCase
{
    public function test_billing_tasks_and_reminders_run_only_while_billing_is_enabled(): void
    {
        $events = collect(app(Schedule::class)->events())->filter(fn ($e) => str_contains((string) $e->command, 'hl:billing-'));
        $this->assertCount(7, $events);

        BillingSetting::updateOrCreate(['key' => 'enabled'], ['value' => '0']);
        $this->app->forgetInstance(\App\Domain\Billing\BillingSettings::class);
        foreach ($events as $event) {
            $this->assertFalse($event->filtersPass($this->app), $event->command);
        }

        BillingSetting::updateOrCreate(['key' => 'enabled'], ['value' => '1']);
        $this->app->forgetInstance(\App\Domain\Billing\BillingSettings::class);
        foreach ($events as $event) {
            $this->assertTrue($event->filtersPass($this->app), $event->command);
        }

        $other = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains((string) $e->command, 'hl:expire-waiting'));
        BillingSetting::updateOrCreate(['key' => 'enabled'], ['value' => '0']);
        $this->app->forgetInstance(\App\Domain\Billing\BillingSettings::class);
        $this->assertTrue($other->filtersPass($this->app));
    }
}
