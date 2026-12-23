<?php

namespace App\Filament\Admin\Resources\BookingResource\Pages;

use App\Filament\Admin\Resources\BookingResource;
use App\Support\TestMode;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    /** Mode essai de la session de l'administrateur : ses réservations sur une fiche réelle sont marquées « essai » dès leur création. */
    protected function getHeaderActions(): array
    {
        $toggle = fn (bool $on) => Action::make($on ? 'testModeOn' : 'testModeOff')
            ->label(__($on ? 'partner.test_mode_on' : 'partner.test_mode_off'))->icon('heroicon-o-beaker')->color($on ? 'gray' : 'warning')
            ->visible(fn () => TestMode::active() !== $on)
            ->requiresConfirmation()->modalDescription(__('partner.test_mode_confirm'))
            ->action(function () use ($on): void {
                TestMode::set($on);
                Notification::make()->title(__($on ? 'partner.test_mode_enabled' : 'partner.test_mode_disabled'))->success()->send();
            });

        return [$toggle(true), $toggle(false)];
    }
}
