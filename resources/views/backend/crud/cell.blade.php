@php
    $type = $column['type'] ?? 'text';
    $value = null;
    if ($type !== 'relation') {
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
@else
    {{ filled($value) ? $value : '—' }}
@endif
