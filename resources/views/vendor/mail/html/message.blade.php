<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="rtrim(config('app.url'), '/').'/'.(in_array(app()->getLocale(), config('hl.locales'), true) ? app()->getLocale() : config('app.locale'))">
@if ($logo = \App\Support\DocumentLogo::url(\App\Support\DocumentLogo::PATH))
<img src="{{ $logo }}" alt="{{ config('app.name') }}" height="60" style="height:60px;max-height:60px;width:auto">
@else
{{ config('app.name') }}
@endif
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
© {{ date('Y') }} {{ config('app.name') }}. {{ __('All rights reserved.') }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
