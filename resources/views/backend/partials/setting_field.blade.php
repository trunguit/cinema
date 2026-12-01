@php
    $name = $field['name'];
    $id = $module.'-'.str_replace('_', '-', $name);
    $current = old($name, $record->{$name});
@endphp
@if ($field['type'] === 'image')
    @include('backend.partials.media_image_picker', ['inputId' => $id, 'value' => $current, 'pickerLabel' => $field['label']])
@else
    <div class="grid gap-2">
        <label for="{{ $id }}">{{ $field['label'] }}</label>
        @if ($field['type'] === 'select')
            <select class="rounded-lg border border-border bg-bg px-3 py-2" id="{{ $id }}" name="{{ $name }}">
                <option value="">{{ $field['blank'] ?? '—' }}</option>
                @foreach ($field['options'] as $value => $optionLabel)
                    <option value="{{ $value }}" @selected((string) $current === (string) $value)>{{ $optionLabel }}</option>
                @endforeach
            </select>
        @elseif ($field['type'] === 'textarea')
            <textarea class="rounded-lg border border-border bg-bg px-3 py-2" id="{{ $id }}" name="{{ $name }}" rows="3">{{ $current }}</textarea>
        @else
            <input class="rounded-lg border border-border bg-bg px-3 py-2" type="{{ $field['type'] === 'number' ? 'number' : 'text' }}" id="{{ $id }}" name="{{ $name }}" value="{{ $current }}">
        @endif
        @error($name) <p class="text-danger">{{ $message }}</p> @enderror
    </div>
@endif
