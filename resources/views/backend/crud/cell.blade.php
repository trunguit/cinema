@php
    $type = $column['type'] ?? 'text';
    $value = null;
    if ($type === 'translated') {
        $value = $record->translation()?->{$column['key']};
    } elseif ($type !== 'relation') {
        $value = data_get($record, $column['key']);
    } else {
        [$relation, $method] = array_pad(explode('.', $column['key'], 2), 2, null);
        $related = $record->{$relation};
        $value = $related && $method ? $related->{$method}() : $related;
    }
@endphp
@if ($type === 'image')
    @php($imageUrl = filled($value) ? app(\App\Services\FilemanagerService::class)->imagePreviewUrl($value) : null)
    @if ($imageUrl)
        <img src="{{ $imageUrl }}" class="size-12 rounded-lg object-cover" width="48" height="48" alt="" loading="lazy">
    @else
        <span class="text-muted">—</span>
    @endif
@elseif ($type === 'boolean')
    {{ $value ? 'Có' : 'Không' }}

@elseif ($type === 'list')
    {{ filled($value) ? implode(', ', (array) $value) : '—' }}
@elseif ($type === 'money')
    {{ filled($value) ? number_format((float) $value, 0, ',', '.').' đ' : '—' }}
@elseif ($type === 'date')
    {{ $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y') : '—' }}
@else
    {{ filled($value) ? $value : '—' }}
@endif
