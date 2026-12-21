@props(['rows'])
@foreach ($rows as $row)
{{ $row[0] }}{{ __('emails.colon') }} {!! implode(' ; ', (array) $row[1]) !!}
@endforeach
