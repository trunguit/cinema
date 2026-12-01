@extends('backend.layouts.main')

@section('title', 'Ngôn ngữ')

@section('header-actions')
    <a class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-primary px-3 py-2 text-sm text-white"
        href="{{ route('languagesCreate') }}">
        <i class="ph ph-plus text-lg" aria-hidden="true"></i>
        <span>Thêm ngôn ngữ</span>
    </a>
@endsection

@section('content')
<div class="mx-auto w-full max-w-[1600px] p-4 sm:p-5 lg:p-6">
    <header class="mb-5">
        <nav aria-label="Đường dẫn">
            <ol class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
                <li><a class="hover:text-heading" href="{{ route('dashboard') }}">Tổng quan</a></li>
                <li aria-hidden="true"><i class="ph ph-caret-right"></i></li>
                <li class="font-medium text-heading" aria-current="page">Ngôn ngữ</li>
            </ol>
        </nav>
        <h1 class="mt-1.5 text-2xl font-semibold leading-tight tracking-tighter text-heading sm:text-[28px]">Ngôn ngữ</h1>
        <p class="mt-1 text-sm text-muted">Tắt một ngôn ngữ chỉ ẩn nó trên trang chủ; các form nhập trong admin vẫn hiển thị đủ mọi ngôn ngữ.</p>
    </header>

    <section class="flex flex-col rounded-2xl border border-border bg-surface" aria-labelledby="languages-title">
        <div class="border-b border-border-subtle px-4 py-3.5 sm:px-5">
            <h2 id="languages-title" class="text-base font-semibold text-heading">Tất cả ngôn ngữ</h2>
        </div>
        <div class="min-w-0 overflow-x-auto">
            <table class="w-full min-w-[720px] border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-border-subtle bg-subtle">
                        <th class="eyebrow px-4 py-2.5 text-muted text-center" scope="col">Thứ tự</th>
                        <th class="eyebrow px-4 py-2.5 text-muted" scope="col">Cờ</th>
                        <th class="eyebrow px-4 py-2.5 text-muted" scope="col">Tên</th>
                        <th class="eyebrow px-4 py-2.5 text-muted" scope="col">Mã</th>
                        <th class="eyebrow px-4 py-2.5 text-muted" scope="col">Ngôn ngữ chính</th>
                        <th class="eyebrow px-4 py-2.5 text-muted text-center" scope="col">Hiển thị</th>
                        <th class="eyebrow px-4 py-2.5 text-muted" scope="col">Thao tác</th>
                    </tr>
                </thead>
                <tbody data-sort-rows="languages">
                    @foreach ($languages as $language)
                        <tr data-sort-id="{{ $language->id }}" class="border-b border-border-subtle transition-colors hover:bg-subtle">
                            <td class="px-4 py-3 text-center">
                                <form class="inline-flex items-center gap-1" method="POST" action="{{ route('languagesUpdateSettings', $language) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="button" data-sort-handle aria-label="Kéo để đổi thứ tự" title="Kéo để đổi thứ tự"
                                        class="topbar-icon-btn inline-flex size-8 items-center justify-center" style="touch-action: none; cursor: grab">
                                        <i class="ph ph-dots-six-vertical text-lg" aria-hidden="true"></i>
                                    </button>
                                    <input type="number" name="sort_order" min="0" max="2147483647" step="1" required
                                        value="{{ $language->sort_order }}" aria-label="Thứ tự"
                                        class="w-14 rounded-lg border border-border bg-bg px-1 py-1 text-center text-sm" style="width: 3.5rem"
                                        onchange="this.form.requestSubmit()">
                                </form>
                            </td>
                            <td class="px-4 py-3">
                                @if ($language->flagUrl())
                                    <img src="{{ $language->flagUrl() }}" alt="" width="28" height="20" class="h-5 w-7 rounded-sm object-cover">
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <th class="px-4 py-3 font-medium text-heading" scope="row">{{ $language->name }}</th>
                            <td class="px-4 py-3">{{ $language->code }}</td>
                            <td class="px-4 py-3">
                                @if ($language->main_language)
                                    <span class="rounded-full bg-primary-soft px-2 py-0.5 text-xs font-semibold text-primary">Ngôn ngữ chính</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($language->main_language)
                                    <input type="checkbox" class="size-4 accent-primary" aria-label="Ngôn ngữ chính luôn hiển thị" checked disabled>
                                @else
                                    <form method="POST" action="{{ route('languagesUpdateSettings', $language) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="0">
                                        <input type="checkbox" class="size-4 accent-primary cursor-pointer" name="status" value="1"
                                            aria-label="Hiển thị trên trang chủ" @checked($language->status) onchange="this.form.requestSubmit()">
                                    </form>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-3">
                                    <a class="topbar-icon-btn inline-flex size-10 items-center justify-center text-primary" href="{{ route('languagesEdit', $language) }}" aria-label="Sửa ngôn ngữ" title="Sửa"><i class="ph ph-pencil-simple text-lg" aria-hidden="true"></i></a>
                                    @unless ($language->main_language)
                                        <form method="POST" action="{{ route('languagesDestroy', $language) }}" onsubmit="return confirm('Xóa ngôn ngữ này?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="topbar-icon-btn inline-flex size-10 items-center justify-center text-danger" aria-label="Xóa ngôn ngữ" title="Xóa"><i class="ph ph-trash text-lg" aria-hidden="true"></i></button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
<form data-sort-form="languages" method="POST" action="{{ route('languagesReorder') }}" hidden>
    @csrf
    @method('PATCH')
    <input type="hidden" name="moved_id">
    <input type="hidden" name="target_id">
    <input type="hidden" name="place_after">
</form>
@endsection
