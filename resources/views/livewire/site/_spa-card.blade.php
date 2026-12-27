<a class="res card" href="{{ route('spa.show', [$s['slug']] + array_filter(['date' => $searchDate ?? null])) }}">
    <div class="ph {{ ['', 'green', 'sand', 'blue'][$s['id'] % 4] }}">@if ($s['photos'])<img src="{{ $s['photos'][0]['url'] }}" @if ($s['photos'][0]['srcset'] ?? '') srcset="{{ $s['photos'][0]['srcset'] }}" sizes="(min-width: 900px) 260px, (min-width: 600px) 50vw, calc(100vw - 32px)" @endif alt="{{ $s['photos'][0]['caption'] ?? $s['name'] }}" decoding="async" @if ($loop->first && ($priority ?? false)) fetchpriority="high" @elseif ($loop->index > 2) loading="lazy" @endif>@endif</div>
    <div class="body">
        <div class="row" style="align-items:flex-start">
            <div class="sp">
                @if ($s['is_demo'] ?? false)<span class="chip grey xs">{{ __('ui.demo_chip') }}</span>@endif
                <h3>{{ $s['name'] }}</h3>
                <div class="muted small">{{ $s['area'] ? $s['area'].' · ' : '' }}{{ $s['city'] }} · {{ $s['category_label'] }}</div>
                <div class="row" style="margin-top:6px">
                    @if ($s['rating'])<span class="rating"><b>{{ number_format($s['rating'], 1) }}</b><span class="small muted">{{ __(($s['is_demo'] ?? false) ? 'ui.reviews_demo' : 'ui.reviews', ['count' => $s['reviews_count']]) }}</span></span>@else<span class="chip grey">{{ __('ui.no_reviews') }}</span>@endif
                </div>
                <div class="row wrapg" style="margin-top:8px;gap:6px">
                    @foreach (array_slice($s['features'], 0, 3) as $f)<span class="chip">{{ $f }}</span>@endforeach
                    <span class="chip grey">{{ trans_choice('ui.treatments_count', $s['treatments_count'] ?? 0) }}</span>
                </div>
            </div>
            @if ($s['price_from'])<div class="price"><span class="xs muted">{{ __('ui.from') }}</span><br><b>{{ number_format($s['price_from'], 0, ',', "\u{00A0}") }} {{ config('hl.currency') }}</b><br><span class="xs muted">{{ __('ui.per_person') }}</span></div>@endif
        </div>
    </div>
</a>
