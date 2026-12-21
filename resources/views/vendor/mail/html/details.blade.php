@props(['rows'])
{{-- Une ligne par information ; une valeur en tableau donne une ligne de texte par élément. Dernière clé « total » : mise en avant. --}}
<table class="details" width="100%" cellpadding="0" cellspacing="0" role="presentation">
@foreach ($rows as $key => $row)
<tr>
<td class="details-label">{{ $row[0] }}</td>
<td class="details-value{{ $key === 'total' ? ' details-total' : '' }}">{!! implode('<br>', array_map('e', (array) $row[1])) !!}</td>
</tr>
@endforeach
</table>
