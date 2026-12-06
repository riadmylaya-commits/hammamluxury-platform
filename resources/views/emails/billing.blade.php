<x-mail::message>
# {{ __('emails.billing.'.$notification->event.'.title', $vars) }}

{{ __('emails.billing.'.$notification->event.'.intro', $vars) }}

@if($notification->event === 'statement_available')
**{{ __('billing.period') }}{{ __('emails.colon') }}** {{ $vars['period'] }}
**{{ __('billing.total_billable') }}{{ __('emails.colon') }}** {{ $vars['total'] }}

{{ __('emails.billing.statement_available.window', ['day' => app(\App\Domain\Billing\BillingSettings::class)->get('dispute_until_day')]) }}
@endif
@if($note)
**{{ __('billing.credit_note_number') }}{{ __('emails.colon') }}** {{ $note->number }}
**{{ __('billing.invoice_number') }}{{ __('emails.colon') }}** {{ $vars['invoice'] }}
@if($notification->event === 'credit_note_pdf_failed')
**{{ __('billing.pdf_error') }}{{ __('emails.colon') }}** {{ $vars['error'] }}
@else
**{{ __('billing.credit_note_total') }}{{ __('emails.colon') }}** {{ $vars['total'] }}
**{{ __('billing.balance') }}{{ __('emails.colon') }}** {{ $vars['balance'] }}
@if($vars['reverses'])
**{{ __('billing.credit_note_reverses') }}{{ __('emails.colon') }}** {{ $vars['reverses'] }}
@endif
@endif
@elseif($invoice && in_array($notification->event, ['credit_applied', 'credit_refunded'], true))
**{{ __('billing.invoice_number') }}{{ __('emails.colon') }}** {{ $invoice->number }}
**{{ __('billing.credit_source') }}{{ __('emails.colon') }}** {{ $vars['source'] }}
**{{ __('billing.amount') }}{{ __('emails.colon') }}** {{ $vars['amount'] }}
@if($notification->event === 'credit_applied')
**{{ __('billing.balance') }}{{ __('emails.colon') }}** {{ $vars['balance'] }}
@else
**{{ __('billing.refund_on') }}{{ __('emails.colon') }}** {{ $vars['refund_on'] }}
**{{ __('billing.method') }}{{ __('emails.colon') }}** {{ $vars['method'] }}
**{{ __('billing.reference') }}{{ __('emails.colon') }}** {{ $vars['reference'] }}
@endif
**{{ __('billing.credit_remaining') }}{{ __('emails.colon') }}** {{ $vars['remaining'] }}
@elseif($invoice && $notification->event === 'corrections_overdue')
**{{ __('billing.invoice_number') }}{{ __('emails.colon') }}** {{ $invoice->number }}
**{{ __('booking.reference') }}{{ __('emails.colon') }}** {{ $vars['reference'] }}
**{{ __('billing.amount') }}{{ __('emails.colon') }}** {{ $vars['amount'] }}
@elseif($invoice)
**{{ __('billing.invoice_number') }}{{ __('emails.colon') }}** {{ $invoice->number }}
**{{ __('billing.period') }}{{ __('emails.colon') }}** {{ $vars['period'] ?: $invoice->period }}
**{{ __('billing.total_ttc') }}{{ __('emails.colon') }}** {{ $vars['total'] }}
@if($notification->event === 'invoice_issued')
**{{ __('billing.due_at') }}{{ __('emails.colon') }}** {{ $vars['due'] }}
@elseif($notification->event === 'invoice_pdf_failed')
**{{ __('billing.pdf_error') }}{{ __('emails.colon') }}** {{ $vars['error'] }}
@elseif(in_array($notification->event, ['payment_partial', 'payment_received', 'overpayment_detected'], true))
**{{ __('billing.amount_received') }}{{ __('emails.colon') }}** {{ $vars['amount'] }}
**{{ __('billing.balance') }}{{ __('emails.colon') }}** {{ $vars['balance'] }}
@if($vars['receipt'])
**{{ __('billing.receipt') }}{{ __('emails.colon') }}** {{ $vars['receipt'] }}
@endif
@elseif($notification->event === 'receipt_pdf_failed')
**{{ __('billing.receipt') }}{{ __('emails.colon') }}** {{ $vars['receipt'] }}
@else
**{{ __('billing.due_at') }}{{ __('emails.colon') }}** {{ $vars['due'] }}
**{{ __('billing.balance') }}{{ __('emails.colon') }}** {{ $vars['balance'] }}
@endif
@endif
@if($dispute)
**{{ __('booking.reference') }}{{ __('emails.colon') }}** {{ $dispute->booking?->reference }}
**{{ __('billing.spa') }}{{ __('emails.colon') }}** {{ $dispute->spa?->name }}
**{{ __('billing.period') }}{{ __('emails.colon') }}** {{ $dispute->period }}
**{{ __('billing.reason') }}{{ __('emails.colon') }}** {{ __('billing.reason_'.$dispute->reason_code) }}
@if($notification->event === 'dispute_opened')
**{{ __('billing.partner') }}{{ __('emails.colon') }}** {{ $vars['partner'] }}
**{{ __('billing.comment') }}{{ __('emails.colon') }}** {{ $dispute->comment }}
@else
**{{ __('billing.decision') }}{{ __('emails.colon') }}** {{ $vars['decision'] }}
**{{ __('billing.decision_note') }}{{ __('emails.colon') }}** {{ $dispute->decision_note }}
@endif
@endif

{{ __('emails.billing.footer') }}

{{ config('app.name') }}
</x-mail::message>
