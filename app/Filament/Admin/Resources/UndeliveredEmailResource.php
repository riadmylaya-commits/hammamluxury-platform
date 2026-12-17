<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\UndeliveredEmailResource\Pages;
use App\Models\BookingNotification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * E-mails de réservation qui n'ont pas atteint leur destinataire (rejet signalé par le service d'envoi ou échec définitif).
 * Le compteur du menu reste affiché tant qu'un e-mail n'est pas marqué « traité » : l'alerte ne dépend pas d'un e-mail à l'administrateur.
 */
class UndeliveredEmailResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = BookingNotification::class;

    protected static ?string $slug = 'emails-non-distribues';

    protected static ?string $navigationIcon = 'heroicon-o-envelope';

    protected static ?int $navigationSort = 35;

    public static function getModelLabel(): string
    {
        return __('admin.undelivered');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.undelivered_plural');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->undelivered()->with('booking');
    }

    public static function getNavigationBadge(): ?string
    {
        $n = BookingNotification::undelivered()->whereNull('handled_at')->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('when')->label(__('admin.undelivered_when'))
                    ->getStateUsing(fn (BookingNotification $n) => $n->bounced_at ?? $n->failed_at)->dateTime('d/m/Y H:i'),
                Tables\Columns\TextColumn::make('booking.reference')->label(__('partner.reference'))->weight('bold')->searchable()
                    ->url(fn (BookingNotification $n) => BookingResource::getUrl('view', ['record' => $n->booking_id])),
                Tables\Columns\TextColumn::make('recipient')->label(__('admin.undelivered_recipient'))->searchable()
                    ->description(fn (BookingNotification $n) => __('admin.undelivered_audiences')[$n->audience] ?? $n->audience),
                Tables\Columns\TextColumn::make('event')->label(__('admin.undelivered_event')),
                Tables\Columns\TextColumn::make('status')->label(__('admin.undelivered_status'))->badge()->color('danger')
                    ->formatStateUsing(fn ($state) => __('admin.undelivered_statuses')[$state] ?? $state),
                Tables\Columns\TextColumn::make('error')->label(__('admin.undelivered_error'))->limit(60)->tooltip(fn ($state) => $state)->placeholder('—'),
                Tables\Columns\IconColumn::make('handled_at')->label(__('admin.undelivered_handled'))->boolean()
                    ->getStateUsing(fn (BookingNotification $n) => $n->handled_at !== null),
            ])
            ->filters([
                Tables\Filters\Filter::make('open')->label(__('admin.undelivered_open_only'))->default()
                    ->query(fn (Builder $query) => $query->whereNull('handled_at')),
            ])
            ->actions([
                Tables\Actions\Action::make('handle')->label(__('admin.undelivered_handle'))->icon('heroicon-o-check')
                    ->visible(fn (BookingNotification $n) => $n->handled_at === null)
                    ->requiresConfirmation()->modalDescription(__('admin.undelivered_handle_help'))
                    ->action(function (BookingNotification $n) {
                        $n->update(['handled_at' => now()]);
                        $n->booking->log('notification_handled:'.$n->event, 'admin');
                    }),
            ])
            ->emptyStateHeading(__('admin.undelivered_none'));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListUndeliveredEmails::route('/')];
    }
}
