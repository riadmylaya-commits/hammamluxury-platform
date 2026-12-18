{{-- Relevé provisoire : $statement (Statement), $canDispute (bool), $bookingUrl (Closure|null) --}}
@php($cur = config('hl.currency'))
@php($fmt = fn ($v) => \App\Domain\Catalogue\Presentation::ltr((app()->getLocale() === 'en' ? number_format((float) $v, 2, '.', ',') : number_format((float) $v, 2, ',', "\u{00A0}"))."\u{00A0}".$cur))
<div class="space-y-6">
    @include('filament.shared.billing.responsive')
    <x-filament::section icon="heroicon-o-information-circle">
        <p class="text-sm">{{ __('billing.statement_notice') }}</p>
        <p class="mt-1 text-sm text-gray-500">
            {{ $statement->closed ? __('billing.period_closed', ['date' => $statement->acquiredUntil->translatedFormat('d/m/Y')]) : __('billing.period_running', ['date' => $statement->acquiredUntil->translatedFormat('d/m/Y H:i')]) }}
            @if ($statement->disputeUntil)
                · {{ $statement->disputeWindowOpen() ? __('billing.dispute_window_open', ['date' => $statement->disputeUntil->translatedFormat('d/m/Y')]) : __('billing.dispute_window_closed', ['date' => $statement->disputeUntil->translatedFormat('d/m/Y')]) }}
            @endif
        </p>
    </x-filament::section>

    @if ($statement->isEmpty())
        <x-filament::section><p class="text-sm text-gray-500">{{ __('billing.statement_empty') }}</p></x-filament::section>
    @endif

    @foreach ($statement->spas as $section)
        <x-filament::section :heading="$section['spa']?->name ?? '—'" :description="__('billing.subtotal').' : '.$fmt($section['total'])" icon="heroicon-o-building-storefront">
            <div class="overflow-x-auto">
                <table class="hl-rt hl-rt-lg w-full text-sm">
                    <thead class="text-start text-xs uppercase text-gray-500">
                        <tr><th class="py-1 pe-3" style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('booking.reference') }}</th><th class="py-1 pe-3" style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.service_date') }}</th><th class="py-1 pe-3" style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('partner.status') }}</th><th class="py-1 pe-3 text-end" style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.base') }}</th><th class="py-1 pe-3 text-end" style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.rate') }}</th><th class="py-1 pe-3 text-end" style="padding-block:.25rem;padding-inline:0 .75rem">{{ __('billing.commission') }}</th><th class="py-1 ps-4 pe-3" style="padding-block:.25rem;padding-inline:1rem .75rem">{{ __('billing.origin_period') }}</th>@if ($canDispute)<th class="py-1" style="padding:.25rem 0 .25rem 0"></th>@endif</tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                        @foreach ($section['lines'] as $line)
                            <tr>
                                <td data-label="{{ __('booking.reference') }}" class="py-2 pe-3 font-mono" style="padding-block:.5rem;padding-inline:0 .75rem">@if ($bookingUrl && $line['booking_id'])<a class="text-primary-600 underline" href="{{ $bookingUrl($line['booking_id']) }}">{{ $line['reference'] }}</a>@else{{ $line['reference'] }}@endif</td>
                                <td data-label="{{ __('billing.service_date') }}" class="py-2 pe-3" style="padding-block:.5rem;padding-inline:0 .75rem">{{ $line['service_at']?->translatedFormat('d/m/Y H:i') ?? '—' }}</td>
                                <td data-label="{{ __('partner.status') }}" class="py-2 pe-3" style="padding-block:.5rem;padding-inline:0 .75rem">{{ $line['status'] ? (__('ui.status')[$line['status']] ?? $line['status']) : '—' }}</td>
                                <td data-label="{{ __('billing.base') }}" class="py-2 pe-3 text-end" style="padding-block:.5rem;padding-inline:0 .75rem">{{ $line['base'] !== null ? $fmt($line['base']) : '—' }}</td>
                                <td data-label="{{ __('billing.rate') }}" class="py-2 pe-3 text-end" style="padding-block:.5rem;padding-inline:0 .75rem">{{ $line['rate'] !== null ? \App\Domain\Catalogue\Presentation::ltr(rtrim(rtrim(number_format((float) $line['rate'], 2, '.', ''), '0'), '.').' %') : '—' }}</td>
                                <td data-label="{{ __('billing.commission') }}" class="py-2 pe-3 text-end font-semibold" style="padding-block:.5rem;padding-inline:0 .75rem">{{ $fmt($line['amount']) }}@if (count($line['entries']) > 1)<span class="block text-xs font-normal text-gray-500">{{ __('billing.with_corrections', ['n' => count($line['entries']) - 1]) }}</span>@endif</td>
                                <td data-label="{{ __('billing.origin_period') }}" class="py-2 ps-4 pe-3" style="padding-block:.5rem;padding-inline:1rem .75rem"><span class="hl-nw">{{ $line['origin_period'] }}</span>@if ($line['carried'])<span class="block text-xs text-warning-600">{{ __('billing.carried_over') }}</span>@endif</td>
                                @if ($canDispute)
                                    <td class="hl-wide py-2 text-end" style="padding:.5rem 0 .5rem 0">
                                        @if ($line['booking_id'])
                                            <x-filament::button size="xs" color="gray" icon="heroicon-o-flag" wire:click="mountAction('dispute', { booking: {{ $line['booking_id'] }} })">{{ __('billing.dispute_action') }}</x-filament::button>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endforeach

    @if ($statement->spas !== [])
        <x-filament::section>
            <p class="text-base font-semibold">{{ __('billing.total_billable') }} : <span class="whitespace-nowrap" style="white-space:nowrap">{{ $fmt($statement->total) }}</span></p>
            @php($vt = app(\App\Domain\Billing\InvoiceDrafter::class)->totals((float) $statement->total))
            <p class="text-xs text-gray-500">{{ $vt['vat_mode'] === 'ht_plus_vat' && $vt['vat_rate'] !== null ? __('billing.total_help_vat', ['rate' => rtrim(rtrim(number_format($vt['vat_rate'], 2, app()->getLocale() === 'en' ? '.' : ',', ''), '0'), ',.'), 'vat' => $fmt($vt['vat_amount']), 'ttc' => $fmt($vt['total_ttc'])]) : ($vt['vat_mode'] === 'none' ? __('billing.total_help_no_vat') : __('billing.total_help')) }}</p>
        </x-filament::section>
    @endif

    @if ($statement->excluded !== [])
        <x-filament::section :heading="__('billing.excluded_title')" :description="__('billing.excluded_help').' · '.$fmt($statement->excludedTotal)" icon="heroicon-o-pause-circle" collapsible>
            <ul class="space-y-1 text-sm">
                @foreach ($statement->excluded as $line)
                    <li><span class="font-mono">{{ $line['reference'] }}</span> · {{ $line['spa_name'] }} · {{ $line['service_at']?->translatedFormat('d/m/Y') }} · {{ $fmt($line['amount']) }} · <span class="text-warning-600">{{ __('billing.exclusion_'.$line['exclusion']) }}</span></li>
                @endforeach
            </ul>
        </x-filament::section>
    @endif
</div>
