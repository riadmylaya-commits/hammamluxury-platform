@php($cur = config('hl.currency'))
<div class="space-y-4 text-sm">
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-lg border p-3 dark:border-gray-700">
            <div class="font-semibold">{{ __('partner.step_account') }}</div>
            <div>{{ $user->name }} · {{ $user->partner?->company_name }}</div>
            <div class="text-gray-500">{{ $user->email }} · {{ $user->phone }}@if ($user->whatsapp && $user->whatsapp !== $user->phone) · WhatsApp {{ $user->whatsapp }}@endif</div>
        </div>
        <div class="rounded-lg border p-3 dark:border-gray-700">
            <div class="font-semibold">{{ $spa->name }}</div>
            <div>{{ $spa->cityRef?->label() ?? $spa->city }}@if ($spa->area) · {{ $spa->area }}@endif · {{ \App\Models\Category::labelsBySlug()[$spa->category] ?? $spa->category }}</div>
            <div class="text-gray-500">{{ $spa->address }} · {{ $spa->phone }}@if ($spa->whatsapp && $spa->whatsapp !== $spa->phone) · WhatsApp {{ $spa->whatsapp }}@endif</div>
            <div class="text-gray-500">{{ __('partner.license_number') }} : @if ($spa->license_number){{ $spa->license_number }}@if ($spa->licenseAuthorityLabel()) ({{ $spa->licenseAuthorityLabel() }})@endif @else <span class="{{ $spa->licenseExpected() ? 'text-amber-700' : '' }}">{{ __('partner.license_not_provided') }}</span>@endif</div>
        </div>
    </div>

    @if ($spa->photos->isNotEmpty())
        <div class="grid grid-cols-5 gap-2 sm:grid-cols-10">
            @foreach ($spa->photos->sortBy('sort_order') as $p)
                <img src="{{ $p->url() }}" alt="" class="aspect-[4/3] w-full rounded object-cover" loading="lazy">
            @endforeach
        </div>
        <div class="text-gray-500">{{ trans_choice('partner.photos_count', $spa->photos->count(), ['n' => $spa->photos->count()]) }}</div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <div class="font-semibold">{{ __('partner.experiences') }}</div>
            <div>{{ $spa->categories->map->label()->implode(', ') ?: '—' }}</div>
            <div class="mt-2 font-semibold">{{ __('partner.amenities') }}</div>
            <div>{{ $spa->amenities->map->label()->implode(', ') ?: '—' }}</div>
        </div>
        <div>
            <div class="font-semibold">{{ __('partner.step_hours') }}</div>
            @foreach ($spa->hours->sortBy(['weekday', 'opens_min']) as $h)
                <div>{{ $weekdays[$h->weekday] ?? $h->weekday }} : {{ \App\Models\SpaHour::toHhmm($h->opens_min) }}–{{ \App\Models\SpaHour::toHhmm($h->closes_min) }}</div>
            @endforeach
            <div class="mt-2 text-gray-500">
                @if ($capacity['hammam_capacity']) {{ __('partner.hammam_capacity') }} : {{ $capacity['hammam_capacity'] }} · @endif
                @if ($capacity['massage_cabins']) {{ __('partner.massage_cabins') }} : {{ $capacity['massage_cabins'] }} · @endif
                @if ($capacity['treatment_rooms']) {{ __('partner.treatment_rooms') }} : {{ $capacity['treatment_rooms'] }} · @endif
                @if ($capacity['therapists']) {{ __('partner.therapists') }} : {{ $capacity['therapists'] }} · @endif
                @if ($capacity['cabin_buffer_min']) {{ __('partner.cabin_buffer_min') }} : {{ $capacity['cabin_buffer_min'] }} min @endif
            </div>
        </div>
    </div>

    <div>
        <div class="font-semibold">{{ __('partner.step_treatments') }}</div>
        <table class="w-full text-start">
            @foreach ($spa->treatments->sortBy('sort_order') as $t)
                <tr class="border-t dark:border-gray-700">
                    <td class="py-1">@if ($t->featured_badge)<span class="rounded bg-amber-100 px-1.5 py-0.5 text-xs font-semibold text-amber-800">★ {{ __('ui.badge.'.$t->featured_badge) }}</span> @endif{{ $t->name_fr }} <span class="text-gray-500">({{ __('ui.cat')[$t->category] ?? $t->category }})</span>
                        @if ($t->steps->count() > 1)<div class="text-xs text-gray-500">{{ $t->steps->sortBy('position')->map(fn ($s) => $s->displayLabel().' '.$s->duration_min.' min')->implode(' + ') }}</div>@endif
                        @if ($t->included)<div class="text-xs text-gray-500">{{ __('ui.included_title') }} : {{ collect($t->included)->map(fn ($k) => __('ui.included.'.$k))->implode(', ') }}</div>@endif</td>
                    <td class="py-1">{{ \App\Domain\Catalogue\Presentation::duration((int) $t->computedDuration()) }}</td>
                    <td class="py-1 text-end"><bdi dir="ltr">{{ number_format((float) $t->price_solo, 0, ',', "\u{00A0}") }} {{ $cur }}</bdi>@if ($t->price_couple) · {{ __('partner.price_couple') }} <bdi dir="ltr">{{ number_format((float) $t->price_couple, 0, ',', "\u{00A0}") }} {{ $cur }}</bdi>@endif</td>
                </tr>
            @endforeach
        </table>
    </div>

    @if ($missing)
        <div class="rounded-lg border border-danger-300 bg-danger-50 p-3 text-danger-800">
            <div class="font-semibold">{{ __('partner.submit_blocked') }}</div>
            <ul class="list-disc ps-5">@foreach ($missing as $m)<li>{{ $m }}</li>@endforeach</ul>
        </div>
    @else
        <div class="rounded-lg border border-success-300 bg-success-50 p-3 text-success-800">{{ __('partner.summary_ready') }}</div>
    @endif
    <p class="text-gray-500">{{ __('partner.summary_admin_note') }}</p>
</div>
