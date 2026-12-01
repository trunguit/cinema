@extends('backend.layouts.main')

@section('title', $language->exists ? 'Sửa ngôn ngữ' : 'Thêm ngôn ngữ')

@section('header-actions')
    <a class="inline-flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle" href="{{ route('languagesIndex') }}">
        <i class="ph ph-x" aria-hidden="true"></i> Hủy
    </a>
    <button type="submit" form="language-form" class="inline-flex items-center gap-2 rounded-lg bg-primary px-3 py-2 text-sm text-white">
        <i class="ph ph-floppy-disk" aria-hidden="true"></i> Lưu
    </button>
@endsection

@section('content')
@php
    $currentImage = old('image', $language->image);
    $flagBase = asset(config('admin.flags_path'));
@endphp
<div class="mx-auto w-full max-w-[900px] p-4 sm:p-5 lg:p-6">
    <nav aria-label="Đường dẫn" class="flex items-center gap-2 text-xs text-muted">
        <a class="hover:text-heading" href="{{ route('languagesIndex') }}">Ngôn ngữ</a>
        <i class="ph ph-caret-right" aria-hidden="true"></i>
        <span aria-current="page">@yield('title')</span>
    </nav>
    <h1 class="mb-5 mt-1.5 text-2xl font-semibold tracking-tighter text-heading">@yield('title')</h1>

    <form id="language-form" method="POST" enctype="multipart/form-data"
        action="{{ $language->exists ? route('languagesUpdate', $language) : route('languagesStore') }}"
        class="grid gap-4 rounded-2xl border border-border bg-surface p-4 sm:p-5">
        @csrf
        @if ($language->exists)
            @method('PUT')
        @endif

        <div class="grid gap-2">
            <label for="language-name">Tên ngôn ngữ</label>
            <input class="rounded-lg border border-border bg-bg px-3 py-2" id="language-name" name="name" maxlength="255" required value="{{ old('name', $language->name) }}">
            @error('name') <p class="text-danger">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-2">
            <label for="language-code">Mã ngôn ngữ</label>
            @if ($language->exists)
                <input class="rounded-lg border border-border bg-subtle px-3 py-2" id="language-code" value="{{ $language->code }}" readonly aria-describedby="language-code-help">
                <p id="language-code-help" class="text-sm text-muted">Không thể đổi mã sau khi tạo vì nội dung đã gắn với mã này.</p>
            @else
                <input class="rounded-lg border border-border bg-bg px-3 py-2" id="language-code" name="code" maxlength="10" required value="{{ old('code') }}" placeholder="vi, en, ja, zh-cn">
            @endif
            @error('code') <p class="text-danger">{{ $message }}</p> @enderror
        </div>

        <fieldset class="grid gap-3">
            <legend class="mb-1 text-sm font-medium text-heading">Cờ</legend>
            <div class="flex flex-wrap items-center gap-3">
                <select class="rounded-lg border border-border bg-bg px-3 py-2" id="language-image" name="image" aria-label="Chọn cờ có sẵn" data-flag-select>
                    <option value="">Không dùng cờ</option>
                    @foreach ($flags as $flag)
                        <option value="{{ $flag }}" @selected($currentImage === $flag)>{{ $flag }}</option>
                    @endforeach
                    @if (filled($currentImage) && ! in_array($currentImage, $flags, true))
                        <option value="{{ $currentImage }}" selected>{{ $currentImage }}</option>
                    @endif
                </select>
                <img id="language-flag-preview" src="{{ filled($currentImage) ? $flagBase.'/'.$currentImage : '' }}" alt="" width="28" height="20"
                    class="h-5 w-7 rounded-sm object-cover" @if (blank($currentImage)) hidden @endif>
            </div>
            <div class="grid gap-2">
                <label for="language-flag-upload">Hoặc tải cờ mới lên (png, jpg, webp, gif — tối đa 512 KB)</label>
                <input class="rounded-lg border border-border bg-bg px-3 py-2" type="file" id="language-flag-upload" name="flag_upload" accept=".png,.jpg,.jpeg,.webp,.gif">
            </div>
            <p class="text-sm text-muted">Cờ được lưu trong <code>public/{{ config('admin.flags_path') }}</code> nên không bị ảnh hưởng khi xóa hoặc đổi tên trong quản lý file.</p>
            @error('image') <p class="text-danger">{{ $message }}</p> @enderror
            @error('flag_upload') <p class="text-danger">{{ $message }}</p> @enderror
        </fieldset>

        <div class="grid gap-3">
            <label class="inline-flex items-center gap-2">
                <input type="hidden" name="main_language" value="0">
                <input type="checkbox" name="main_language" value="1" class="size-4 accent-primary" @checked(old('main_language', $language->main_language)) @disabled($language->main_language)>
                Ngôn ngữ chính
            </label>
            @if ($language->main_language)
                <input type="hidden" name="main_language" value="1">
                <p class="text-sm text-muted">Muốn đổi ngôn ngữ chính, hãy mở ngôn ngữ khác và đánh dấu nó là ngôn ngữ chính.</p>
            @endif
            @error('main_language') <p class="text-danger">{{ $message }}</p> @enderror

            <label class="inline-flex items-center gap-2">
                <input type="hidden" name="status" value="0">
                <input type="checkbox" name="status" value="1" class="size-4 accent-primary" @checked(old('status', $language->status)) @disabled($language->main_language)>
                Hiển thị trên trang chủ
            </label>
            @if ($language->main_language)
                <input type="hidden" name="status" value="1">
                <p class="text-sm text-muted">Ngôn ngữ chính luôn hiển thị và không thể tắt.</p>
            @endif
        </div>
    </form>
</div>
<script>
    (() => {
        const select = document.querySelector('[data-flag-select]');
        const preview = document.getElementById('language-flag-preview');
        select?.addEventListener('change', () => {
            preview.hidden = select.value === '';
            preview.src = select.value === '' ? '' : @json($flagBase).concat('/', select.value);
        });
    })();
</script>
@endsection
