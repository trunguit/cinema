@extends('backend.layouts.main')

@php
    $formId = $module.'-form';
    $indexUrl = route($routePrefix.'Index', $persistent);
    $contentFields = collect($settingsFields)->where('placement', 'content');
    $sideFields = collect($settingsFields)->where('placement', '!=', 'content');
@endphp

@section('title', $record->exists ? 'Sửa '.$itemLabel : 'Thêm '.$itemLabel)

@section('header-actions')
    <a class="inline-flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle" href="{{ $indexUrl }}">
        <i class="ph ph-x" aria-hidden="true"></i> Hủy
    </a>
    <button type="submit" form="{{ $formId }}" class="inline-flex items-center gap-2 rounded-lg bg-primary px-3 py-2 text-sm text-white">
        <i class="ph ph-floppy-disk" aria-hidden="true"></i> Lưu
    </button>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/vendor/ckeditor5/ckeditor5.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/css/news-form.css') }}">
@endpush

@section('content')
<div class="mx-auto w-full max-w-[1600px] p-4 sm:p-5 lg:p-6">
    <nav aria-label="Đường dẫn" class="flex items-center gap-2 text-xs text-muted">
        <a class="hover:text-heading" href="{{ $indexUrl }}">{{ $moduleLabel }}</a>
        <i class="ph ph-caret-right" aria-hidden="true"></i>
        <span aria-current="page">@yield('title')</span>
    </nav>
    <h1 class="mb-5 mt-1.5 text-2xl font-semibold tracking-tighter text-heading">@yield('title')</h1>

    <form id="{{ $formId }}" method="POST" action="{{ $record->exists ? route($routePrefix.'Update', $record) : route($routePrefix.'Store', $persistent) }}" class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[minmax(0,1fr)_360px] lg:gap-5">
        @csrf
        @if ($record->exists)
            @method('PUT')
        @endif

        @php($sections = $seo ? ['general' => 'General', 'seo' => 'SEO'] : ['general' => 'General'])
        <section class="min-w-0 rounded-2xl border border-border bg-surface" aria-labelledby="{{ $module }}-content" data-tab-group>
            <h2 id="{{ $module }}-content" class="border-b border-border-subtle px-4 py-3.5 font-semibold text-heading sm:px-5">Nội dung</h2>
            @if (count($sections) > 1)
                <div data-tabs role="tablist" aria-label="Nội dung" class="flex gap-4 border-b border-border px-4 sm:px-5">
                    @foreach ($sections as $section => $label)
                        <button type="button" role="tab" id="tab_{{ $section }}" aria-controls="panel-{{ $section }}"
                            class="shrink-0 border-b-2 border-transparent px-2 py-3 text-sm font-medium">{{ $label }}</button>
                    @endforeach
                </div>
            @endif
            @foreach ($sections as $section => $sectionLabel)
                <div id="panel-{{ $section }}" data-tab-group>
                    <div data-tabs role="tablist" aria-label="Ngôn ngữ" class="flex gap-4 overflow-x-auto border-b border-border px-4 sm:px-5">
                        @foreach ($languages as $code => $language)
                            <button type="button" role="tab" id="{{ $section }}-tab-{{ $code }}" aria-controls="{{ $section }}-panel-{{ $code }}"
                                class="inline-flex shrink-0 items-center gap-2 border-b-2 border-transparent px-2 py-3 text-sm font-medium">
                                @if ($language->flagUrl())
                                    <img src="{{ $language->flagUrl() }}" alt="" width="20" height="14">
                                @endif
                                {{ $language->name }}
                            </button>
                        @endforeach
                    </div>
                    @foreach ($languages as $code => $language)
                        <div id="{{ $section }}-panel-{{ $code }}" class="grid gap-4 p-4 sm:p-5">
                            <h3 data-tab-heading class="font-semibold">{{ $language->name }}</h3>
                            @if ($section === 'seo')
                                @foreach ($seoFields as $key => $label)
                                    @include('backend.partials.translated_field', ['prefix' => $module.'-seo', 'type' => in_array($key, ['meta_description', 'meta_keyword'], true) ? 'textarea' : 'text'])
                                @endforeach
                            @else
                                @foreach ($detailFields as $key => $field)
                                    @include('backend.partials.translated_field', ['prefix' => $module.'-general', 'label' => $field['label'], 'type' => $field['type']])
                                @endforeach
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach

            @if ($contentFields->isNotEmpty())
                <div class="grid gap-4 border-t border-border p-4 sm:grid-cols-2 sm:p-5">
                    @foreach ($contentFields as $field)
                        <div @class(['sm:col-span-2' => ! empty($field['wide'])])>
                            @include('backend.partials.setting_field', ['field' => $field])
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <div class="grid gap-4">
            <section class="rounded-2xl border border-border bg-surface" aria-labelledby="{{ $module }}-settings">
                <div class="border-b border-border-subtle px-4 py-3.5 sm:px-5">
                    <h2 id="{{ $module }}-settings" class="text-base font-semibold text-heading">Cài đặt</h2>
                </div>
                <div class="grid gap-4 p-4 sm:p-5">
                    @foreach ($sideFields as $field)
                        @include('backend.partials.setting_field', ['field' => $field])
                    @endforeach
                    <div class="grid gap-2">
                        <label for="{{ $module }}-status">Trạng thái</label>
                        <select class="rounded-lg border border-border bg-bg px-3 py-2" id="{{ $module }}-status" name="status">
                            <option value="1" @selected((int) old('status', $record->status ?? 1) === 1)>Hiển thị</option>
                            <option value="0" @selected((int) old('status', $record->status ?? 1) === 0)>Ẩn</option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <label for="{{ $module }}-order">Thứ tự</label>
                        <input class="rounded-lg border border-border bg-bg px-3 py-2" type="number" id="{{ $module }}-order" name="sort_order"
                            min="0" max="2147483647" value="{{ old('sort_order', $record->sort_order ?? 0) }}" required>
                    </div>
                </div>
            </section>
        </div>
    </form>
</div>
@if (collect($detailFields)->contains(fn ($field) => str_starts_with($field['type'], 'editor')))
    <script defer src="{{ asset('backend/vendor/ckeditor5/ckeditor5.umd.js') }}"></script>
    <script defer src="{{ asset('backend/vendor/ckeditor5/vi.umd.js') }}"></script>
    <script defer src="{{ asset('backend/js/editors.js') }}"></script>
@endif
@endsection