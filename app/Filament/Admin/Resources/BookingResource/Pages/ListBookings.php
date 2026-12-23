<?php

namespace App\Filament\Admin\Resources\BookingResource\Pages;

use App\Filament\Admin\Resources\BookingResource;
use App\Support\PlatformSettings;
use App\Support\TestMode;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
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

        $limit = Action::make('pendingLimit')->label(__('partner.pending_limit_action'))->icon('heroicon-o-hand-raised')->color('gray')
            ->modalDescription(fn () => __('partner.pending_limit_help', ['max' => PlatformSettings::maxPendingRequests()]))
            ->form([TextInput::make('max')->label(__('partner.pending_limit_label'))->integer()->minValue(1)->maxValue(PlatformSettings::MAX_PENDING_LIMIT)->required()
                ->default(fn () => PlatformSettings::maxPendingRequests())])
            ->action(function (array $data): void {
                PlatformSettings::setMaxPendingRequests((int) $data['max']);
                Notification::make()->title(__('partner.pending_limit_saved'))->success()->send();
            });

        return [$limit, $toggle(true), $toggle(false)];
    }
}
