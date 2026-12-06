@php
    $name = $field['name'];
    $id = $module . '-' . str_replace('_', '-', $name);
    $current = old($name, $record->{$name});
    if ($current instanceof \Carbon\CarbonInterface) {
        $current = $current->format('Y-m-d');
    }
@endphp
@if ($field['type'] === 'image')
    @include('backend.partials.media_image_picker', [
        'inputId' => $id,
        'value' => $current,
        'pickerLabel' => $field['label'],
    ])
@elseif ($field['type'] === 'checkboxes')
    @php($checked = array_map('strval', (array) $current))
    <fieldset class="grid gap-2" id="{{ $id }}">
        <legend class="mb-2">{{ $field['label'] }}</legend>
        <div class="flex flex-wrap gap-4">
            @foreach ($field['options'] as $value => $optionLabel)
                <label class="inline-flex items-center gap-2">
                    <input type="checkbox" class="size-4 accent-primary" name="{{ $name }}[]" value="{{ $value }}"
                        @checked(in_array((string) $value, $checked, true))>
                    {{ $optionLabel }}
                </label>
            @endforeach
        </div>
        @error($name)
            <p class="text-danger">{{ $message }}</p>
        @enderror
        @error($name.'.*')
            <p class="text-danger">{{ $message }}</p>
        @enderror
    </fieldset>
@else
    <div class="grid gap-2">
        <label for="{{ $id }}">{{ $field['label'] }}</label>
        @if ($field['type'] === 'select')
            <select class="rounded-lg border border-border bg-bg px-3 py-2" id="{{ $id }}"
                name="{{ $name }}">
                <option value="">{{ $field['blank'] ?? '—' }}</option>
                @foreach ($field['options'] as $value => $optionLabel)
                    <option value="{{ $value }}" @selected((string) $current === (string) $value)>{{ $optionLabel }}</option>
                @endforeach
            </select>
        @elseif ($field['type'] === 'textarea')
            <textarea class="rounded-lg border border-border bg-bg px-3 py-2" id="{{ $id }}" name="{{ $name }}"
                rows="3">{{ $current }}</textarea>
        @else
            <input class="rounded-lg border border-border bg-bg px-3 py-2"
                type="{{ in_array($field['type'], ['number', 'date'], true) ? $field['type'] : 'text' }}"
                id="{{ $id }}" name="{{ $name }}" value="{{ $current }}">
        @endif
        @error($name)
            <p class="text-danger">{{ $message }}</p>
        @enderror
    </div>
@endif
