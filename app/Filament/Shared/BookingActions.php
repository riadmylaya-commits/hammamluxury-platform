<?php

namespace App\Filament\Shared;

use App\Domain\Booking\BookingException;
use App\Domain\Booking\BookingService;
use App\Domain\Booking\CancellationService;
use App\Domain\Booking\IncidentService;
use App\Domain\Phone\PhoneNumber;
use App\Models\Booking;
use App\Models\BookingParticipant;
use App\Models\BookingRefund;
use App\Models\BookingRefundRequest;
use App\Models\CancellationRequest;
use App\Models\ClientIncident;
use Filament\Actions\Action as PageAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action;
use Illuminate\Support\Str;

/** Actions et fiche réservation communes aux espaces partenaire et administration. */
class BookingActions
{
    public static function statusColor(string $status): string
    {
        return match ($status) {
            'waiting' => 'warning',
            'confirmed' => 'success',
            'completed' => 'info',
            'declined', 'cancelled', 'expired', 'no_show', 'partner_no_show' => 'danger',
            default => 'gray',
        };
    }

    /** Justificatif facultatif (photo/PDF), stocké sur le disque privé, jamais servi publiquement. */
    public static function evidenceUpload(string $label): FileUpload
    {
        return FileUpload::make('evidence')->label($label)->disk('local')->directory('evidence')->visibility('private')
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])->maxSize(8192)
            ->helperText(__('partner.evidence_help'));
    }

    /** Aide de l'action Accepter ; fiche référencée : rappel de la vérification, des réservations confirmées et des autres demandes en attente qui recoupent le créneau. */
    public static function acceptHelp(Booking $b): string
    {
        if (! $b->spa->isReferenced()) {
            return __('partner.accept_help');
        }
        $text = __('partner.accept_help_referenced');
        // Statuts séparés : d'abord les réservations confirmées, puis les autres demandes encore en attente.
        $groups = app(BookingService::class)->slotOverlaps($b)->groupBy('status');
        $parts = [];
        foreach (['confirmed', 'waiting'] as $status) {
            if ($rows = $groups->get($status)) {
                $parts[] = $rows->count().' '.__('partner.accept_slot_'.$status).' : '
                    .$rows->map(fn (Booking $o) => $o->reference.' ('.$o->start_at->format('H:i').'–'.$o->end_at->format('H:i').')')->implode(', ');
            }
        }
        if ($parts !== []) {
            $text .= ' '.__('partner.accept_slot_overlaps', ['groups' => implode(' ; ', $parts)]);
        }

        return $text;
    }

    /**
     * @param  class-string<Action|PageAction>  $class
     * @return array<Action|PageAction>
     */
    public static function all(string $actor = 'partner', string $class = Action::class): array
    {
        $run = function (Booking $booking, string $method, array $args = []) use ($actor): void {
            try {
                $done = match ($method) {
                    'accept' => 'partner.done_accept',
                    'decline' => 'partner.done_decline',
                    'cancel' => $booking->isWaiting() ? 'partner.done_cancel_request' : 'partner.done_cancel_booking',
                    default => 'partner.action_done',
                };
                app(BookingService::class)->{$method}($booking, $actor, ...$args);
                Notification::make()->title(__($done))->success()->send();
            } catch (BookingException $e) {
                Notification::make()->title(__('partner.action_failed'))->body($e->getMessage())->danger()->send();
            }
        };

        return [
            $class::make('accept')->label(__('partner.accept'))->icon('heroicon-o-check')->color('success')
                ->visible(fn (Booking $b) => $b->isWaiting() && ($actor !== 'partner' || $b->spa->managed_by !== 'admin'))
                ->requiresConfirmation()
                ->modalDescription(fn (Booking $b) => self::acceptHelp($b))
                ->form(fn (Booking $b) => $b->spa->isReferenced() ? [
                    Textarea::make('spa_check')->label(__('partner.spa_check'))->rows(2)->required()->minLength(5)->maxLength(300)
                        ->placeholder(__('partner.spa_check_placeholder'))->helperText(__('partner.spa_check_help')),
                    Checkbox::make('spa_verified')->label(__('partner.spa_verified'))->accepted()->required(),
                ] : [])
                ->action(fn (Booking $b, array $data) => $run($b, 'accept', [null, $data['spa_check'] ?? null])),
            $class::make('decline')->label(__('partner.decline'))->icon('heroicon-o-x-mark')->color('danger')
                ->visible(fn (Booking $b) => $b->isWaiting() && ($actor !== 'partner' || $b->spa->managed_by !== 'admin'))
                ->form([
                    // Liste native du navigateur : sur téléphone, le sélecteur du système ne peut pas être recouvert par les boutons de la fenêtre.
                    Select::make('reason')->label(__('partner.decline_reason'))->options(__('partner.decline_reasons'))->required()->native()->live()
                        // Sur un petit écran, la liste native coupe un libellé long : le motif choisi est répété en entier sous le champ.
                        ->helperText(fn (Get $get) => filled($label = __('partner.decline_reasons')[$get('reason')] ?? null)
                            ? trim(__('partner.decline_reason_chosen', ['reason' => $label]).' '.($get('reason') === 'full' ? __('partner.decline_full_help') : ''))
                            : null),
                    Textarea::make('note')->label(__('partner.decline_note'))->rows(3)->maxLength(500)
                        ->required(fn (Get $get) => $get('reason') === 'other'),
                ])
                ->requiresConfirmation()->modalDescription(__('partner.decline_help'))
                // « Confirmer » reste inactif (toucher, souris et clavier) tant que le motif obligatoire n'est pas choisi :
                // sans x-bind, le bouton d'envoi de Filament retire l'attribut disabled côté navigateur.
                ->modalSubmitAction(function ($action, $livewire) {
                    $missing = blank($livewire->mountedTableActionsData[0]['reason'] ?? $livewire->mountedActionsData[0]['reason'] ?? null);

                    return $action->disabled($missing)->extraAttributes($missing ? ['x-bind:disabled' => 'true'] : []);
                })
                ->action(fn (Booking $b, array $data) => $run($b, 'decline', [$data['reason'] ?? null, $data['note'] ?? null, auth()->id()])),
            $class::make('complete')->label(__('partner.complete'))->icon('heroicon-o-flag')->color('info')
                ->visible(fn (Booking $b) => $actor === 'admin' && $b->isConfirmed() && $b->end_at->isPast())
                ->action(fn (Booking $b) => $run($b, 'complete')),
            $class::make('no_show')->label(__('partner.no_show'))->icon('heroicon-o-user-minus')->color('gray')
                ->visible(fn (Booking $b) => $actor === 'admin'
                    ? in_array($b->status, ['confirmed', 'completed'], true) && $b->start_at->isPast()
                    : $b->partnerNoShowWindowOpen())
                ->modalHeading(__('partner.no_show'))
                ->modalDescription(fn (Booking $b) => __('partner.no_show_help', ['until' => $b->end_at->copy()->addHours(Booking::NO_SHOW_WINDOW_HOURS)->format('d/m H:i')]))
                ->form(fn (Booking $b) => [
                    Radio::make('fee')->label(__('partner.no_show_fee_question'))->required()->options([
                        'apply' => __('partner.no_show_fee_apply', ['amount' => number_format((float) $b->total, 0, ',', "\u{00A0}").' '.config('hl.currency')]),
                        'waive' => __('partner.no_show_fee_waive'),
                    ])->descriptions([
                        'apply' => __('partner.no_show_fee_apply_help'),
                        'waive' => __('partner.no_show_fee_waive_help'),
                    ])->default('apply'),
                    Textarea::make('note')->label(__('partner.no_show_note'))->rows(2)->maxLength(500),
                ])
                ->modalSubmitActionLabel(__('partner.no_show_confirm'))
                ->action(fn (Booking $b, array $data) => $run($b, 'noShow', [$data['fee'] !== 'waive', $data['note'] ?? null])),
            $class::make('partner_no_show')->label(__('partner.partner_no_show'))->icon('heroicon-o-building-storefront')->color('danger')
                ->visible(fn (Booking $b) => $actor === 'admin' && in_array($b->status, ['confirmed', 'completed'], true) && $b->start_at->isPast())
                ->requiresConfirmation()->modalDescription(__('partner.partner_no_show_help'))
                ->form([Textarea::make('note')->label(__('partner.no_show_note'))->rows(2)->maxLength(500)])
                ->action(fn (Booking $b, array $data) => $run($b, 'partnerNoShow', [$data['note'] ?? null])),
            $class::make('reportGuest')->label(__('partner.report_guest'))->icon('heroicon-o-flag')->color('warning')
                ->visible(fn (Booking $b) => $actor === 'partner' && $b->canReportGuest())
                ->modalHeading(__('partner.report_guest'))->modalDescription(__('partner.report_guest_help'))
                ->form([
                    Select::make('category')->label(__('partner.report_category'))->required()->native(false)
                        ->options(collect(ClientIncident::CATEGORIES)->mapWithKeys(fn ($c) => [$c => __('partner.report_categories.'.$c)])->all()),
                    Textarea::make('description')->label(__('partner.report_description'))->rows(4)->required()->minLength(20)->maxLength(2000)
                        ->placeholder(__('partner.report_description_placeholder')),
                    self::evidenceUpload(__('partner.report_evidence')),
                ])
                ->modalSubmitActionLabel(__('partner.send_report'))
                ->action(function (Booking $b, array $data) {
                    try {
                        app(IncidentService::class)->reportGuest($b, auth()->user(), $data['category'], $data['description'], $data['evidence'] ?? null);
                        Notification::make()->title(__('partner.report_sent'))->body(__('partner.report_sent_body'))->success()->send();
                    } catch (BookingException $e) {
                        Notification::make()->title(__('partner.action_failed'))->body($e->getMessage())->danger()->send();
                    }
                }),
            $class::make('rotateLink')->label(__('partner.rotate_link'))->icon('heroicon-o-link-slash')->color('gray')
                ->visible(fn (Booking $b) => $actor === 'admin')
                ->requiresConfirmation()->modalDescription(__('partner.rotate_link_help'))
                ->form([Radio::make('mode')->label(__('partner.rotate_link_mode'))->required()->default('rotate')->options([
                    'rotate' => __('partner.rotate_link_rotate'), 'revoke' => __('partner.rotate_link_revoke'),
                ])])
                ->action(function (Booking $b, array $data) {
                    ($data['mode'] ?? 'rotate') === 'revoke' ? $b->revokeManageToken('admin') : $b->rotateManageToken('admin');
                    Notification::make()->title(__('partner.action_done'))->success()->send();
                }),
            $class::make('cancel')->label(fn (Booking $b) => __($b->isRequest() ? 'partner.cancel_request' : 'partner.cancel'))->icon('heroicon-o-trash')->color('danger')
                ->visible(fn (Booking $b) => $actor === 'admin' && $b->canCancel('admin'))
                ->requiresConfirmation()->modalDescription(__('partner.cancel_help'))
                ->action(fn (Booking $b) => $run($b, 'cancel')),
            $class::make('requestCancellation')->label(__('partner.request_cancellation'))->icon('heroicon-o-hand-raised')->color('danger')
                ->visible(fn (Booking $b) => $actor === 'partner' && $b->canRequestCancellation())
                ->modalHeading(__('partner.request_cancellation'))->modalDescription(__('partner.request_cancellation_help'))
                ->form([
                    Select::make('reason_code')->label(__('partner.cancellation_reason_code'))->required()->native(false)->live()
                        ->options(collect(CancellationRequest::REASON_CODES)->mapWithKeys(fn ($c) => [$c => __('partner.cancellation_reason_codes.'.$c)])->all()),
                    Textarea::make('reason')->label(__('partner.cancellation_reason'))->rows(4)->required()
                        ->minLength(fn (Get $get) => $get('reason_code') === 'other' ? 30 : 20)->maxLength(1000)
                        ->placeholder(__('partner.cancellation_reason_placeholder'))
                        ->helperText(fn (Get $get) => $get('reason_code') === 'other' ? __('partner.cancellation_other_help') : null),
                    self::evidenceUpload(__('partner.cancellation_evidence')),
                ])
                ->modalSubmitActionLabel(__('partner.send_request'))
                ->action(function (Booking $b, array $data) {
                    try {
                        app(CancellationService::class)->request($b, auth()->user(), $data['reason'], $data['reason_code'], $data['evidence'] ?? null);
                        Notification::make()->title(__('partner.cancellation_requested'))->body(__('partner.cancellation_requested_body'))->success()->send();
                    } catch (BookingException $e) {
                        Notification::make()->title(__('partner.action_failed'))->body($e->getMessage())->danger()->send();
                    }
                }),
            $class::make('payment')->label(__('partner.payment'))->icon('heroicon-o-banknotes')->color('gray')
                ->visible(fn (Booking $b) => ($actor === 'admin' || $b->payment_status !== 'refunded') && (in_array($b->status, ['confirmed', 'completed', 'no_show'], true)
                    || ($actor === 'admin' && in_array($b->status, ['cancelled', 'partner_no_show'], true))))
                ->fillForm(fn (Booking $b) => ['payment_status' => $b->payment_status])
                ->form(fn (Booking $b) => [Select::make('payment_status')->label(__('partner.payment_status'))->required()->native(false)
                    // « Remboursé » annule la commission : réservé à l'administration ; le partenaire dépose une demande de remboursement.
                    ->options($actor === 'admin' ? __('partner.payment_statuses') : array_diff_key(__('partner.payment_statuses'), ['refunded' => true]))])
                ->modalDescription(__('booking.finance_payment_declaration'))
                ->action(fn (Booking $b, array $data) => $run($b, 'setPaymentStatus', [$data['payment_status']])),
            $class::make('partialRefund')->label(__($actor === 'admin' ? 'partner.partial_refund' : 'partner.refund_request'))->icon('heroicon-o-receipt-refund')->color('gray')
                ->visible(fn (Booking $b) => $b->refundableAmount() > 0)
                ->modalDescription(__($actor === 'admin' ? 'partner.partial_refund_help' : 'partner.refund_request_help'))
                ->modalSubmitActionLabel($actor === 'admin' ? null : __('partner.send_request'))
                ->fillForm(fn () => ['token' => (string) Str::uuid()])
                ->form(function (Booking $b) use ($actor) {
                    $max = round($b->refundableAmount() - ($actor === 'admin' ? 0 : $b->pendingRefundRequestAmount()), 2);

                    return [
                        Hidden::make('token')->required(),
                        TextInput::make('amount')->label(__('partner.partial_refund_amount'))->numeric()->inputMode('decimal')->step('0.01')->minValue(0.01)
                            ->maxValue($max)->suffix($b->currency)->required()
                            ->helperText(__('partner.partial_refund_remaining', ['amount' => number_format($max, 2, ',', "\u{00A0}").' '.$b->currency])),
                        Textarea::make('reason')->label(__('partner.partial_refund_reason'))->rows(2)->required()->maxLength(500),
                        ...($actor === 'admin' ? [] : [self::evidenceUpload(__('partner.refund_evidence'))->directory(BookingRefundRequest::EVIDENCE_DIR)->required()->helperText(__('partner.refund_evidence_help'))]),
                        Checkbox::make('confirm_duplicate')->label(__('partner.partial_refund_confirm_duplicate'))
                            ->visible($b->refundedAmount() > 0 || ($actor !== 'admin' && $b->pendingRefundRequestAmount() > 0)),
                    ];
                })
                ->action(function (Booking $b, array $data) use ($actor) {
                    try {
                        $service = app(BookingService::class);
                        if ($actor === 'admin') {
                            $service->recordPartialRefund($b, $actor, (string) $data['amount'], (string) $data['reason'], (string) $data['token'], auth()->id(), (bool) ($data['confirm_duplicate'] ?? false));
                            Notification::make()->title(__('partner.partial_refund_done'))->success()->send();
                        } else {
                            $evidence = $data['evidence'] ?? null;
                            $service->requestRefund($b, auth()->user(), (string) $data['amount'], (string) $data['reason'], is_string($evidence) ? $evidence : null, (string) $data['token'], (bool) ($data['confirm_duplicate'] ?? false));
                            Notification::make()->title(__('partner.refund_request_sent'))->body(__('partner.refund_request_sent_body'))->success()->send();
                        }
                    } catch (BookingException $e) {
                        Notification::make()->title(__('partner.action_failed'))->body($e->getMessage())->danger()->send();
                    }
                }),
            $class::make('reverseRefund')->label(__('partner.refund_reverse'))->icon('heroicon-o-arrow-uturn-left')->color('gray')
                ->visible(fn (Booking $b) => $actor === 'admin' && self::reversibleRefunds($b) !== [])
                ->modalDescription(__('partner.refund_reverse_help'))
                ->form(fn (Booking $b) => [
                    Select::make('refund')->label(__('partner.refund_reverse_which'))->options(self::reversibleRefunds($b))->required()->native(false),
                    Textarea::make('reason')->label(__('partner.refund_reverse_reason'))->rows(2)->required()->maxLength(500),
                ])
                ->action(function (Booking $b, array $data) use ($actor) {
                    try {
                        $id = $data['refund'] ?? null;
                        $refund = is_scalar($id) && ctype_digit((string) $id) ? BookingRefund::where('booking_id', $b->id)->find((int) $id) : null;
                        if (! $refund) {
                            throw BookingException::make('refund', 'refund_not_allowed', [], 404);
                        }
                        app(BookingService::class)->reversePartialRefund($refund, $actor, $data['reason'], auth()->id());
                        $b->refresh();
                        Notification::make()->title(__('partner.action_done'))->success()->send();
                    } catch (BookingException $e) {
                        Notification::make()->title(__('partner.action_failed'))->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }

    /** @return array<int, string> Saisies de remboursement encore annulables (ni annulations, ni déjà annulées). */
    public static function reversibleRefunds(Booking $b): array
    {
        return $b->refunds()->whereNull('reverses_id')->whereDoesntHave('reversal')->get()
            ->mapWithKeys(fn (BookingRefund $r) => [$r->id => $r->created_at->timezone(config('hl.timezone'))->format('d/m/Y H:i').' — '.number_format($r->amount, 2, ',', "\u{00A0}").' '.$r->currency])->all();
    }

    /** Ajout d'une note interne (jamais visible du client). */
    public static function addNote(string $class = PageAction::class): PageAction|Action
    {
        return $class::make('addNote')->label(__('partner.add_note'))->icon('heroicon-o-pencil-square')->color('gray')
            ->modalHeading(__('partner.internal_notes'))->modalDescription(__('partner.internal_notes_help'))
            ->form([Textarea::make('body')->label(__('partner.note'))->rows(3)->required()->maxLength(1000)->placeholder(__('partner.note_placeholder'))])
            ->action(function (Booking $b, array $data) {
                $b->notes()->create(['spa_id' => $b->spa_id, 'user_id' => auth()->id(), 'body' => trim($data['body'])]);
                Notification::make()->title(__('partner.note_saved'))->success()->send();
            });
    }

    public static function requestColor(string $status): string
    {
        return match ($status) {
            'pending' => 'warning',
            'accepted' => 'danger',
            'refused', 'rescheduled' => 'success',
            default => 'gray',
        };
    }

    public static function paymentColor(string $status): string
    {
        return match ($status) {
            'paid' => 'success',
            'partial' => 'warning',
            'refunded' => 'gray',
            default => 'info',
        };
    }

    /** Schéma d'infolist d'une réservation. */
    public static function infolist(bool $withCommission = false): array
    {
        $money = fn ($state) => number_format((float) $state, fmod((float) $state, 1) ? 2 : 0, ',', "\u{00A0}").' '.config('hl.currency');

        return [
            Section::make(fn (Booking $record) => __($record->isRequest() ? 'partner.request' : 'partner.booking'))->schema([
                TextEntry::make('reference')->label(__('partner.reference'))->weight('bold')->copyable(),
                TextEntry::make('status')->label(__('partner.status'))->badge()
                    ->formatStateUsing(fn ($state, Booking $record) => $record->statusLabel())->color(fn ($state) => self::statusColor($state)),
                TextEntry::make('start_at')->label(__('partner.date_time'))->dateTime('l d F Y · H:i'),
                TextEntry::make('end_at')->label(__('partner.end'))->time('H:i'),
                TextEntry::make('party')->label(__('partner.party')),
                TextEntry::make('duration_min')->label(__('partner.duration'))->suffix(__('ui.min')),
                TextEntry::make('total')->label(__('partner.total'))->formatStateUsing($money)->weight('bold'),
                TextEntry::make('expires_at')->label(__('partner.expires_at'))->since()->visible(fn (Booking $b) => $b->isWaiting()),
                TextEntry::make('source')->label(__('partner.source'))->badge()->color(fn ($state) => $state === 'partner' ? 'info' : 'gray')
                    ->formatStateUsing(fn ($state, Booking $b) => (__('partner.sources')[$state] ?? $state).($b->channel ? ' · '.(__('partner.channels')[$b->channel] ?? $b->channel) : '')),
                TextEntry::make('payment_status')->label(__('booking.finance_payment_declared'))->badge()
                    ->formatStateUsing(fn ($state, Booking $record) => $record->paymentLabel())
                    ->color(fn ($state) => self::paymentColor((string) $state))
                    ->helperText(__('booking.finance_payment_declaration')),
                TextEntry::make('refunded_amount')->label(__('partner.refunded_amount'))->formatStateUsing($money)->visible(fn (Booking $b) => $b->refundedAmount() > 0),
                TextEntry::make('commissionable_amount')->label(__('partner.commissionable'))->visible($withCommission)->formatStateUsing($money)
                    // Après un remboursement validé, la base affichée est celle sur laquelle la commission est réellement calculée.
                    ->getStateUsing(fn (Booking $b) => $b->refundedAmount() > 0 && (float) $b->total > 0 ? round($b->commissionableAmount() * $b->amountDue() / (float) $b->total, 2) : $b->commissionableAmount()),
                TextEntry::make('commission_amount')->label(__('partner.commission'))->getStateUsing(fn (Booking $b) => $b->commissionDue())->formatStateUsing($money)
                    ->helperText(fn (Booking $b) => $b->nothingDue() ? __('partner.nothing_due') : $b->commission_pct.' %')->visible($withCommission),
                TextEntry::make('net')->label(__('partner.net_partner'))->getStateUsing(fn (Booking $b) => $b->netDue())->formatStateUsing($money)->weight('bold')->visible($withCommission),
                TextEntry::make('commission_estimate')->label(__('booking.finance_commission_estimate'))->getStateUsing(fn (Booking $b) => $b->commission_amount)->formatStateUsing($money)
                    ->visible(fn (Booking $b) => $withCommission && in_array($b->status, ['waiting', 'confirmed'], true)),
                TextEntry::make('net_estimate')->label(__('booking.finance_net_estimate'))->getStateUsing(fn (Booking $b) => $b->netForPartner())->formatStateUsing($money)
                    ->visible(fn (Booking $b) => $withCommission && in_array($b->status, ['waiting', 'confirmed'], true)),
                TextEntry::make('no_show_fee')->label(__('partner.no_show_fee'))->badge()->visible(fn (Booking $b) => $b->status === 'no_show')
                    ->getStateUsing(fn (Booking $b) => $b->no_show_fee_waived ? __('partner.no_show_fee_waived') : $money($b->no_show_fee))
                    ->color(fn (Booking $b) => $b->no_show_fee_waived ? 'gray' : 'warning'),
            ])->columns(4),

            Section::make(__('partner.refunds_history'))->visible(fn (Booking $b) => $b->refunds()->exists())->schema([
                RepeatableEntry::make('refunds')->label('')->schema([
                    TextEntry::make('created_at')->label('')->dateTime('d/m/Y H:i'),
                    TextEntry::make('amount')->label('')->formatStateUsing(fn ($state, BookingRefund $r) => number_format((float) $state, 2, ',', "\u{00A0}").' '.$r->currency)->weight('bold')
                        ->badge(fn (BookingRefund $r) => $r->isReversal())->color(fn (BookingRefund $r) => $r->isReversal() ? 'gray' : null),
                    TextEntry::make('actor')->label('')->formatStateUsing(fn ($state) => __('partner.actors')[$state] ?? $state)
                        ->helperText(fn (BookingRefund $r) => $r->isReversal() ? __('partner.refund_reversal') : ($r->reversal ? __('partner.refund_reversed_badge') : null)),
                    TextEntry::make('reason')->label('')->columnSpan(['lg' => 2]),
                ])->columns(5),
            ]),

            Section::make(__('partner.refund_requests'))->visible(fn (Booking $b) => $b->refundRequests()->exists())
                ->description(__('partner.refund_requests_help'))->schema([
                    RepeatableEntry::make('refundRequests')->label('')->schema([
                        TextEntry::make('created_at')->label('')->dateTime('d/m/Y H:i'),
                        TextEntry::make('amount')->label('')->formatStateUsing(fn ($state, BookingRefundRequest $r) => number_format((float) $state, 2, ',', "\u{00A0}").' '.$r->currency)->weight('bold'),
                        TextEntry::make('status')->label('')->badge()->formatStateUsing(fn ($state) => __('partner.refund_request_statuses')[$state] ?? $state)
                            ->color(fn ($state) => match ($state) {
                                'pending' => 'warning', 'accepted' => 'success', default => 'danger'
                            }),
                        TextEntry::make('reason')->label('')
                            ->helperText(fn (BookingRefundRequest $r) => $r->decision_note ? __('partner.decision_note').__('emails.colon').' '.$r->decision_note : null)->columnSpan(['lg' => 2]),
                    ])->columns(5),
                ]),

            Section::make(__('partner.participants'))->schema([
                RepeatableEntry::make('participants')->label('')->schema([
                    TextEntry::make('participant_no')->label('#')->formatStateUsing(fn ($state, $record) => $record->party > 1 ? "$state (×{$record->party})" : $state),
                    TextEntry::make('treatment_name')->label(__('partner.treatment')),
                    TextEntry::make('extras_label')->label(__('partner.extras'))
                        ->getStateUsing(fn (BookingParticipant $p) => collect($p->extras ?: [])->map(fn ($e) => ($e['name'] ?? '').(($e['qty'] ?? 1) > 1 ? ' ×'.$e['qty'] : ''))->implode(', ') ?: '—'),
                    TextEntry::make('duration_min')->label(__('partner.duration'))->suffix(__('ui.min')),
                    TextEntry::make('price')->label(__('partner.price'))->formatStateUsing($money),
                ])->columns(5),
            ]),

            Section::make(__('partner.customer'))->schema([
                TextEntry::make('customer')->label(__('partner.name'))->getStateUsing(fn (Booking $b) => $b->customerName()),
                TextEntry::make('email')->label(__('ui.email'))->copyable()->visible($withCommission),
                TextEntry::make('phone')->label(__('partner.phone'))->copyable(fn (Booking $b) => $withCommission || $b->contactVisibleToPartner())
                    ->formatStateUsing(fn (?string $state, Booking $b) => $withCommission || $b->contactVisibleToPartner() ? PhoneNumber::format($state) : __('partner.contact_hidden_until_confirmed')),
                TextEntry::make('hotel')->label(__('partner.hotel'))->placeholder('—'),
                TextEntry::make('note')->label(__('partner.customer_note'))->placeholder('—')->columnSpanFull(),
            ])->columns(4),

            Section::make(__('partner.declined_block'))->visible(fn (Booking $b) => $b->decline !== null)->schema([
                TextEntry::make('decline.reason')->label(__('partner.decline_reason'))->badge()->color('danger')
                    ->formatStateUsing(fn ($state) => __('partner.decline_reasons')[$state] ?? $state),
                TextEntry::make('decline.user.name')->label(__('partner.declined_by'))->placeholder('—')
                    ->formatStateUsing(fn ($state, Booking $b) => $state ?: __('admin.decline_actors')[$b->decline->actor] ?? $b->decline->actor),
                TextEntry::make('decline.created_at')->label(__('partner.decided_at'))->dateTime('d/m/Y H:i'),
                TextEntry::make('decline.engine_available')->label(__('admin.decline_engine'))->badge()->visible($withCommission)
                    ->formatStateUsing(fn ($state) => $state === null ? __('admin.decline_engine_unknown') : ($state ? __('admin.decline_engine_yes') : __('admin.decline_engine_no')))
                    ->color(fn ($state, Booking $b) => $b->decline->isSuspicious() ? 'danger' : 'gray')->helperText(__('admin.decline_engine_help')),
                TextEntry::make('decline.note')->label(__('partner.decline_note'))->placeholder('—')->columnSpanFull(),
            ])->columns(4),

            Section::make(__('partner.internal_notes'))->description(__('partner.internal_notes_help'))->collapsed()->schema([
                RepeatableEntry::make('notes')->label('')->schema([
                    TextEntry::make('created_at')->label('')->dateTime('d/m/Y H:i'),
                    TextEntry::make('user.name')->label('')->placeholder('—'),
                    TextEntry::make('body')->label('')->columnSpan(['lg' => 2]),
                ])->columns(4),
            ]),

            Section::make(__('partner.cancellation_requests'))->collapsed()->visible(fn (Booking $b) => $b->cancellationRequests()->exists())->schema([
                RepeatableEntry::make('cancellationRequests')->label('')->schema([
                    TextEntry::make('created_at')->label(__('partner.requested_at'))->dateTime('d/m/Y H:i'),
                    TextEntry::make('status')->label(__('partner.status'))->badge()
                        ->formatStateUsing(fn ($state) => __('partner.cancellation_statuses')[$state] ?? $state)->color(fn ($state) => self::requestColor($state)),
                    TextEntry::make('client_response')->label(__('partner.client_response'))->placeholder(__('partner.no_response_yet'))
                        ->formatStateUsing(fn ($state) => __('partner.client_responses')[$state] ?? $state),
                    TextEntry::make('decided_at')->label(__('partner.decided_at'))->dateTime('d/m/Y H:i')->placeholder('—'),
                    TextEntry::make('reason_code')->label(__('partner.cancellation_reason_code'))->placeholder('—')
                        ->formatStateUsing(fn ($state) => $state ? __('partner.cancellation_reason_codes.'.$state) : null),
                    TextEntry::make('proposed_start_at')->label(__('partner.proposed_start_at'))->dateTime('d/m/Y H:i')->placeholder('—')
                        ->helperText(fn (CancellationRequest $r) => $r->proposal_response ? __('partner.proposal_responses')[$r->proposal_response] ?? $r->proposal_response : null),
                    TextEntry::make('reason')->label(__('partner.cancellation_reason'))->columnSpanFull(),
                    TextEntry::make('decision_note')->label(__('partner.decision_note'))->placeholder('—')->columnSpanFull()->visible($withCommission),
                ])->columns(4),
            ]),

            Section::make(__('partner.messages'))->description(__('partner.messages_admin_help'))->collapsed()->visible($withCommission)->schema([
                RepeatableEntry::make('messages')->label('')->schema([
                    TextEntry::make('created_at')->label('')->dateTime('d/m/Y H:i'),
                    TextEntry::make('sender')->label('')->badge()->formatStateUsing(fn ($state) => __('partner.senders')[$state] ?? $state)
                        ->color(fn ($state) => $state === 'client' ? 'info' : 'primary'),
                    TextEntry::make('body')->label('')->columnSpan(['lg' => 2]),
                ])->columns(4)->placeholder(__('partner.no_messages')),
            ]),

            Section::make(__('partner.guest_reports'))->collapsed()->visible(fn (Booking $b) => $b->incidents()->exists())->schema([
                RepeatableEntry::make('incidents')->label('')->schema([
                    TextEntry::make('created_at')->label('')->dateTime('d/m/Y H:i'),
                    TextEntry::make('category')->label('')->badge()->color('warning')->formatStateUsing(fn ($state) => __('partner.report_categories.'.$state)),
                    TextEntry::make('status')->label('')->badge()->formatStateUsing(fn ($state) => __('admin.incident_statuses')[$state] ?? $state)->visible($withCommission),
                    TextEntry::make('description')->label('')->columnSpanFull(),
                ])->columns(3),
            ]),

            Section::make(__('partner.history'))->collapsed()->schema([
                RepeatableEntry::make('events')->label('')->schema([
                    TextEntry::make('created_at')->label('')->dateTime('d/m/Y H:i'),
                    TextEntry::make('type')->label('')->formatStateUsing(fn ($state, $record) => $record->label()),
                    TextEntry::make('actor')->label('')->placeholder('—'),
                ])->columns(3),
            ]),
        ];
    }
}
