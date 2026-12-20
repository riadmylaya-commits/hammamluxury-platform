<?php

namespace App\Filament\Admin\Resources;

use App\Domain\Policy\CancellationPolicy;
use App\Filament\Admin\Resources\BookingResource\Pages;
use App\Filament\Shared\BookingActions;
use App\Models\Booking;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?int $navigationSort = 30;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('partner.booking');
    }

    public static function getPluralModelLabel(): string
    {
        return __('partner.bookings');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** Carte compacte d'une réservation pour la liste sur téléphone (les colonnes détaillées restent sur ordinateur). */
    public static function mobileCard(Booking $b): HtmlString
    {
        $palette = ['success' => 'background:#dcfce7;color:#166534', 'warning' => 'background:#fef3c7;color:#92400e', 'danger' => 'background:#fee2e2;color:#991b1b', 'info' => 'background:#dbeafe;color:#1e40af', 'gray' => 'background:#f3f4f6;color:#374151'];
        $badge = fn (string $label, string $color) => '<span style="display:inline-block;border-radius:.375rem;padding:.1rem .5rem;font-size:.75rem;font-weight:600;'.($palette[$color] ?? $palette['gray']).'">'.e($label).'</span>';
        $muted = 'style="color:#6b7280;font-size:.8rem"';

        return new HtmlString(implode('', [
            '<div style="font-weight:700">'.e($b->reference).' '.$badge($b->statusLabel(), BookingActions::statusColor($b->status)).($b->is_test ? ' '.$badge(__('partner.test_booking'), 'info') : '').'</div>',
            '<div style="white-space:normal">'.e((string) $b->spa?->name).'</div>',
            '<div>'.e($b->start_at->format('d/m/Y H:i')).' <span '.$muted.'>· '.e($b->customerName()).' · '.$b->party.' '.e(__('partner.pers')).'</span></div>',
            '<div><strong>'.e(number_format((float) $b->total, 0, ',', "\u{00A0}")).' '.e(config('hl.currency')).'</strong></div>',
        ]));
    }

    /** Marquage individuel d'une réservation d'essai (administration seule) : rien n'est supprimé. @return list<Tables\Actions\Action> */
    public static function testActions(): array
    {
        $toggle = fn (bool $test) => Tables\Actions\Action::make($test ? 'markTest' : 'unmarkTest')
            ->label(__($test ? 'partner.test_mark' : 'partner.test_unmark'))->icon('heroicon-o-beaker')->color('gray')
            ->visible(fn (Booking $b) => (bool) $b->is_test !== $test)
            ->requiresConfirmation()->modalDescription(__('partner.test_mark_confirm'))
            ->action(function (Booking $b) use ($test): void {
                try {
                    $b->markTest($test, 'admin');
                } catch (\LogicException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });

        return [$toggle(true), $toggle(false)];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['spa', 'participants']))
            ->columns([
                Tables\Columns\TextColumn::make('m_card')->label('')->state(fn (Booking $b) => static::mobileCard($b))->html()->wrap()->hiddenFrom('xl'),
                Tables\Columns\TextColumn::make('reference')->visibleFrom('xl')->label(__('partner.reference'))->searchable()->weight('bold')
                    ->description(fn (Booking $b) => $b->is_test ? __('partner.test_booking') : null),
                Tables\Columns\TextColumn::make('status')->visibleFrom('xl')->label(__('partner.status'))->badge()
                    ->formatStateUsing(fn ($state, Booking $record) => $record->statusLabel())
                    ->color(fn ($state) => BookingActions::statusColor($state)),
                Tables\Columns\TextColumn::make('spa.name')->visibleFrom('xl')->label(__('admin.spa'))->searchable()->wrap(),
                Tables\Columns\TextColumn::make('start_at')->visibleFrom('xl')->label(__('partner.date_time'))->dateTime('d/m/y H:i')->sortable(),
                Tables\Columns\TextColumn::make('customer')->visibleFrom('xl')->label(__('partner.customer'))->getStateUsing(fn (Booking $b) => $b->customerName())->searchable(['first_name', 'last_name', 'email'])->wrap(),
                Tables\Columns\TextColumn::make('party')->visibleFrom('2xl')->label(__('partner.party')),
                Tables\Columns\TextColumn::make('total')->visibleFrom('xl')->label(__('partner.total'))->money(config('hl.currency'), locale: 'fr')->sortable(),
                Tables\Columns\TextColumn::make('commission_amount')->visibleFrom('xl')->label(__('partner.commission'))->getStateUsing(fn (Booking $b) => $b->commissionDue())->money(config('hl.currency'), locale: 'fr')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('rate_type')->visibleFrom('xl')->label(__('partner.rate_type'))->badge()->color(fn ($state) => $state === 'non_refundable' ? 'success' : 'gray')->formatStateUsing(fn ($state) => __('partner.rate_types.'.$state))->toggleable()->visible(fn () => CancellationPolicy::nrEnabled())->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('payment_status')->visibleFrom('xl')->label(__('partner.payment'))->badge()
                    ->formatStateUsing(fn ($state, Booking $record) => $record->paymentLabel())
                    ->color(fn ($state) => BookingActions::paymentColor((string) $state))->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('source')->visibleFrom('xl')->label(__('partner.source'))->badge()->color(fn ($state) => $state === 'partner' ? 'info' : 'gray')
                    ->formatStateUsing(fn ($state, Booking $b) => $b->channel ? (__('partner.channels')[$b->channel] ?? $b->channel) : __('partner.sources')[$state] ?? $state)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('source')->label(__('partner.source'))->options(__('partner.sources')),
                Tables\Filters\SelectFilter::make('status')->label(__('partner.status'))->options(Booking::statusOptions())->multiple(),
                Tables\Filters\SelectFilter::make('spa_id')->label(__('admin.spa'))->relationship('spa', 'name'),
                Tables\Filters\TernaryFilter::make('is_test')->label(__('partner.test_filter')),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([Tables\Actions\ViewAction::make(), ...BookingActions::all('admin'), ...static::testActions()])->label(__('admin.actions_menu'))->tooltip(__('admin.actions_menu'))->extraAttributes(['class' => 'hl-card-only', 'aria-label' => __('admin.actions_menu')]),
                Tables\Actions\ViewAction::make()->extraAttributes(['class' => 'hl-table-only']),
                Tables\Actions\ActionGroup::make([...BookingActions::all('admin'), ...static::testActions()])->label(__('admin.actions_menu'))->tooltip(__('admin.actions_menu'))->extraAttributes(['class' => 'hl-table-only', 'aria-label' => __('admin.actions_menu')]),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema(BookingActions::infolist(withCommission: true));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookings::route('/'),
            'view' => Pages\ViewBooking::route('/{record}'),
        ];
    }
}
