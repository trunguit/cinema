@php
    $previewUrl = filled($value) ? app(\App\Services\FilemanagerService::class)->imagePreviewUrl($value) : null;
@endphp

<div class="grid gap-2" data-image-picker>
    <span class="text-sm font-medium text-heading"> {{ $pickerLabel ?? 'Ảnh đại diện' }} </span>
    <input type="hidden" id="{{ $inputId }}" name="image" value="{{ $value }}">
    <div class="flex flex-wrap items-center gap-3">
        <a class="article-image-picker" href="{{ route('filemanagerIndex') }}" aria-label="Chọn {{ $pickerLabel ?? 'ảnh đại diện' }}"
            data-open-filemanager data-filemanager-target="{{ $inputId }}">
            <img data-image-preview @if ($previewUrl) src="{{ $previewUrl }}" @else hidden @endif alt="">
            <span data-image-placeholder @if ($previewUrl) hidden @endif>
                <i class="ph ph-image-square" aria-hidden="true"></i> Chọn ảnh
            </span>
        </a>
        <button type="button" data-image-remove @unless (filled($value)) hidden @endunless
            class="rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle">
            <i class="ph ph-x" aria-hidden="true"></i> Bỏ ảnh
        </button>
    </div>
    @error('image') <p class="text-danger">{{ $message }}</p> @enderror
</div>
