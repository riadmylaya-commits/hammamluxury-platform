<?php

namespace App\Filament\Admin\Resources;

use App\Domain\Booking\BookingException;
use App\Domain\Booking\BookingService;
use App\Filament\Admin\Resources\BookingRefundRequestResource\Pages;
use App\Models\BookingRefundRequest;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Demandes de remboursement des partenaires : justificatif, acceptation ou refus motivé. La commission ne change qu'à l'acceptation. */
class BookingRefundRequestResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = BookingRefundRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-receipt-refund';

    protected static ?int $navigationSort = 36;

    public static function getModelLabel(): string
    {
        return __('admin.refund_request');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.refund_requests');
    }

    public static function getNavigationBadge(): ?string
    {
        $n = BookingRefundRequest::where('status', 'pending')->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        $decide = function (BookingRefundRequest $r, string $decision, ?string $note): void {
            try {
                app(BookingService::class)->decideRefundRequest($r, auth()->user(), $decision, $note);
                Notification::make()->title(__('partner.action_done'))->success()->send();
            } catch (BookingException $e) {
                Notification::make()->title(__('partner.action_failed'))->body($e->getMessage())->danger()->send();
            }
        };
        $money = fn ($state, BookingRefundRequest $r) => number_format((float) $state, 2, ',', "\u{00A0}").' '.$r->currency;

        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['booking', 'spa.partner', 'requester']))
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label(__('partner.requested_at'))->dateTime('d/m/Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('booking.reference')->label(__('partner.reference'))->searchable()->weight('bold')
                    ->url(fn (BookingRefundRequest $r) => BookingResource::getUrl('view', ['record' => $r->booking_id])),
                Tables\Columns\TextColumn::make('spa.name')->label(__('admin.spa'))->searchable()->description(fn (BookingRefundRequest $r) => $r->spa->partner?->company_name),
                Tables\Columns\TextColumn::make('booking.total')->label(__('partner.total'))->formatStateUsing($money),
                Tables\Columns\TextColumn::make('amount')->label(__('partner.partial_refund_amount'))->formatStateUsing($money)->weight('bold'),
                Tables\Columns\TextColumn::make('reason')->label(__('partner.partial_refund_reason'))->limit(60)->wrap()->tooltip(fn (BookingRefundRequest $r) => $r->reason),
                Tables\Columns\TextColumn::make('status')->label(__('partner.status'))->badge()
                    ->formatStateUsing(fn ($state) => __('partner.refund_request_statuses')[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'pending' => 'warning', 'accepted' => 'success', default => 'danger'
                    }),
                Tables\Columns\TextColumn::make('decided_at')->label(__('partner.decided_at'))->dateTime('d/m/Y H:i')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('decision_note')->label(__('partner.decision_note'))->limit(60)->wrap()->placeholder('—')->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label(__('partner.status'))->options(__('partner.refund_request_statuses'))->default('pending'),
                Tables\Filters\SelectFilter::make('spa_id')->label(__('admin.spa'))->relationship('spa', 'name'),
            ])
            ->actions([
                Tables\Actions\Action::make('evidence')->label(__('admin.view_evidence'))->icon('heroicon-o-paper-clip')->color('gray')
                    ->visible(fn (BookingRefundRequest $r) => BookingRefundRequest::validEvidencePath($r->evidence_path))
                    ->action(fn (BookingRefundRequest $r) => BookingRefundRequest::validEvidencePath($r->evidence_path) ? Storage::disk('local')->download($r->evidence_path) : null),
                Tables\Actions\Action::make('acceptRefund')->label(__('admin.accept_refund'))->icon('heroicon-o-check')->color('success')
                    ->visible(fn (BookingRefundRequest $r) => $r->isPending())->requiresConfirmation()
                    ->modalDescription(__('admin.accept_refund_help'))
                    ->form([Textarea::make('note')->label(__('partner.decision_note'))->rows(2)->maxLength(1000)])
                    ->action(fn (BookingRefundRequest $r, array $data) => $decide($r, 'accepted', $data['note'] ?? null)),
                Tables\Actions\Action::make('refuseRefund')->label(__('admin.refuse_refund'))->icon('heroicon-o-x-mark')->color('danger')
                    ->visible(fn (BookingRefundRequest $r) => $r->isPending())->requiresConfirmation()
                    ->modalDescription(__('admin.refuse_refund_help'))
                    ->form([Textarea::make('note')->label(__('admin.refuse_refund_reason'))->rows(2)->required()->maxLength(1000)])
                    ->action(fn (BookingRefundRequest $r, array $data) => $decide($r, 'refused', $data['note'] ?? null)),
            ])
            ->emptyStateHeading(__('admin.no_refund_requests'));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListBookingRefundRequests::route('/')];
    }
}
