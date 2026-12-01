@php
    $field = "details.$code.$key";
    $id = "$prefix-$code-$key";
    $name = "details[$code][$key]";
    $value = old($field, $details->get($code)?->{$key});
    $type = $type ?? 'text';
    $editorClass = match ($type) { 'editor-lite' => 'editor-desc', 'editor' => 'editor-full', default => '' };
@endphp
<div class="grid min-w-0 gap-2" @if ($editorClass !== '') data-editor-field @endif>
    <label for="{{ $id }}">{{ $label }}</label>
    @if ($type !== 'text')
        <textarea class="rounded-lg border border-border bg-bg px-3 py-2 {{ $editorClass }}" id="{{ $id }}" name="{{ $name }}" rows="3"
            @error($field) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror>{{ $value }}</textarea>
    @else
        <input class="rounded-lg border border-border bg-bg px-3 py-2" id="{{ $id }}" name="{{ $name }}" maxlength="255" value="{{ $value }}"
            @required($key === 'name' && $code === $mainLanguageCode)
            @error($field) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror>
    @endif
    @error($field)
        <p id="{{ $id }}-error" class="text-danger">{{ $message }}</p>
    @enderror
</div>
