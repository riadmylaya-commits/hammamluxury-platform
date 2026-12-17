<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\MailReturnResource\Pages;
use App\Models\MailReturn;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rejets signalés par le service d'envoi sans identifiant d'e-mail reconnu : aucune réservation n'a été marquée.
 * L'administrateur vérifie à la main ; le compteur du menu reste affiché tant que le retour n'est pas marqué « vérifié ».
 */
class MailReturnResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = MailReturn::class;

    protected static ?string $slug = 'rejets-a-verifier';

    protected static ?string $navigationIcon = 'heroicon-o-envelope-open';

    protected static ?int $navigationSort = 36;

    public static function getModelLabel(): string
    {
        return __('admin.mail_return');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.mail_return_plural');
    }

    public static function getNavigationBadge(): ?string
    {
        $n = MailReturn::whereNull('handled_at')->count();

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
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label(__('admin.undelivered_when'))->dateTime('d/m/Y H:i'),
                Tables\Columns\TextColumn::make('recipient')->label(__('admin.undelivered_recipient'))->searchable()
                    ->description(fn (MailReturn $r) => __('admin.mail_return_candidates').' '.(implode(', ', $r->candidateReferences()) ?: '—')),
                Tables\Columns\TextColumn::make('reason')->label(__('admin.undelivered_error'))->limit(60)->tooltip(fn ($state) => $state)->placeholder('—'),
                Tables\Columns\IconColumn::make('handled_at')->label(__('admin.mail_return_handled'))->boolean()
                    ->getStateUsing(fn (MailReturn $r) => $r->handled_at !== null),
            ])
            ->filters([
                Tables\Filters\Filter::make('open')->label(__('admin.undelivered_open_only'))->default()
                    ->query(fn (Builder $query) => $query->whereNull('handled_at')),
            ])
            ->actions([
                Tables\Actions\Action::make('handle')->label(__('admin.mail_return_handle'))->icon('heroicon-o-check')
                    ->visible(fn (MailReturn $r) => $r->handled_at === null)
                    ->requiresConfirmation()->modalDescription(__('admin.mail_return_handle_help'))
                    ->action(fn (MailReturn $r) => $r->update(['handled_at' => now()])),
            ])
            ->emptyStateHeading(__('admin.mail_return_none'));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListMailReturns::route('/')];
    }
}
