@extends('backend.layouts.main')

@php
    $listTitle = $isTrash ? 'Thùng rác · '.$title : $title;
    $canCreate = \Illuminate\Support\Facades\Route::has($routePrefix.'Create');
    $canTrash = \Illuminate\Support\Facades\Route::has($routePrefix.'Trash');
    $canReorder = \Illuminate\Support\Facades\Route::has($routePrefix.'Reorder');
    $canDelete = \Illuminate\Support\Facades\Route::has($routePrefix.'Destroy');
    $canEdit = \Illuminate\Support\Facades\Route::has($routePrefix.'Edit');
    $columnCount = count($columns) + 4;
@endphp

@section('title', $listTitle)

@section('header-actions')
    @if ($backUrl)
        <a class="rounded-lg border border-border bg-subtle px-3 py-2 text-sm" href="{{ $backUrl }}">
            <i class="ph ph-arrow-left" aria-hidden="true"></i> Quay lại
        </a>
    @endif
    @if ($canTrash)
        <a class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle"
            href="{{ route($routePrefix.($isTrash ? 'Index' : 'Trash'), $persistent) }}">
            <i class="ph {{ $isTrash ? 'ph-arrow-left' : 'ph-trash' }} text-lg" aria-hidden="true"></i>
            <span>{{ $isTrash ? 'Về danh sách' : 'Thùng rác' }}</span>
        </a>
    @endif
    @if ($canCreate && ! $isTrash)
        <a class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-primary px-3 py-2 text-sm text-white"
            href="{{ route($routePrefix.'Create', $persistent) }}">
            <i class="ph ph-plus text-lg" aria-hidden="true"></i>
            <span>Thêm {{ $itemLabel }}</span>
        </a>
    @endif
@endsection

@section('content')
<div class="mx-auto w-full max-w-[1600px] p-4 sm:p-5 lg:p-6">
    <header class="mb-5">
        <nav aria-label="Đường dẫn">
            <ol class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
                <li><a class="hover:text-heading" href="{{ route('dashboard') }}">Tổng quan</a></li>
                <li aria-hidden="true"><i class="ph ph-caret-right"></i></li>
                <li class="font-medium text-heading" aria-current="page">{{ $listTitle }}</li>
            </ol>
        </nav>
        <h1 class="mt-1.5 text-2xl font-semibold leading-tight tracking-tighter text-heading sm:text-[28px]">{{ $listTitle }}</h1>
    </header>

    <section class="flex flex-col rounded-2xl border border-border bg-surface" aria-labelledby="{{ $module }}-title">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border-subtle px-4 py-3.5 sm:px-5">
            <h2 id="{{ $module }}-title" class="text-base font-semibold text-heading">{{ $isTrash ? 'Đã xóa' : 'Tất cả' }}</h2>
            <form method="GET" role="search" action="{{ route($routePrefix.($isTrash ? 'Trash' : 'Index')) }}" class="flex flex-wrap items-center gap-2">
                @foreach ($persistent as $key => $value)
                    @if (filled($value))
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                @yield('list-filters')
                <div class="relative">
                    <label for="{{ $module }}-search" class="sr-only">Tìm theo tên</label>
                    <i class="ph ph-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" aria-hidden="true"></i>
                    <input class="h-10 w-full rounded-xl border border-border bg-subtle pl-9 pr-3 text-sm" id="{{ $module }}-search" name="name" type="search" value="{{ $filters['name'] }}" placeholder="Tên {{ $itemLabel }}">
                </div>
                <button type="submit" class="rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle">Tìm</button>
            </form>
        </div>

        <div class="min-w-0 overflow-x-auto">
            <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-border-subtle bg-subtle">
                        <th class="eyebrow px-4 py-2.5 text-muted text-center" scope="col">Thứ tự</th>
                        <th class="eyebrow px-4 py-2.5 text-muted" scope="col">Tên</th>
                        @foreach ($columns as $column)
                            <th class="eyebrow px-4 py-2.5 text-muted" scope="col">{{ $column['label'] }}</th>
                        @endforeach
                        <th class="eyebrow px-4 py-2.5 text-muted text-center" scope="col">Trạng thái</th>
                        <th class="eyebrow px-4 py-2.5 text-muted" scope="col">Thao tác</th>
                    </tr>
                </thead>
                <tbody data-sort-rows="{{ $module }}">
                    @forelse ($records as $record)
                        <tr data-sort-id="{{ $record->id }}" class="border-b border-border-subtle transition-colors hover:bg-subtle">
                            <td class="px-4 py-3 text-center">
                                @if ($isTrash || ! $canReorder)
                                    {{ $record->sort_order ?? 0 }}
                                @else
                                    <form class="inline-flex items-center gap-1" method="POST" action="{{ route($routePrefix.'UpdateSettings', $record) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="button" data-sort-handle aria-label="Kéo để đổi thứ tự"
                                            title="Kéo để đổi thứ tự" class="topbar-icon-btn inline-flex size-8 items-center justify-center"
                                            style="touch-action: none; cursor: grab">
                                            <i class="ph ph-dots-six-vertical text-lg" aria-hidden="true"></i>
                                        </button>
                                        <input type="number" name="sort_order" min="0" max="2147483647" step="1" required
                                            value="{{ $record->sort_order ?? 0 }}" aria-label="Thứ tự"
                                            class="w-14 rounded-lg border border-border bg-bg px-1 py-1 text-center text-sm" style="width: 3.5rem"
                                            onchange="this.form.requestSubmit()">
                                    </form>
                                @endif
                            </td>
                            <th class="px-4 py-3" scope="row">
                                <span class="font-medium text-heading">{{ $record->translatedName($mainLanguageCode) }}</span>
                            </th>
                            @foreach ($columns as $column)
                                <td class="px-4 py-3">@include('backend.crud.cell', ['record' => $record, 'column' => $column])</td>
                            @endforeach
                            <td class="px-4 py-3 text-center">
                                @if ($isTrash || ! $canEdit)
                                    <input type="checkbox" class="size-4 accent-primary" aria-label="Hiển thị"
                                        @checked((int) ($record->status ?? 1) === 1) disabled>
                                @else
                                    <form method="POST" action="{{ route($routePrefix.'UpdateSettings', $record) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="0">
                                        <input type="checkbox" class="size-4 accent-primary cursor-pointer" name="status" value="1"
                                            aria-label="Hiển thị" @checked((int) ($record->status ?? 1) === 1)
                                            onchange="this.form.requestSubmit()">
                                    </form>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-3">
                                    @if ($isTrash)
                                        <form method="POST" action="{{ route($routePrefix.'Restore', $record) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="text-primary underline">Khôi phục</button>
                                        </form>
                                        <form method="POST" action="{{ route($routePrefix.'ForceDestroy', $record) }}" onsubmit="return confirm('Xóa vĩnh viễn {{ $itemLabel }} này?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="topbar-icon-btn inline-flex size-10 items-center justify-center text-danger" aria-label="Xóa vĩnh viễn" title="Xóa vĩnh viễn"><i class="ph ph-trash text-lg" aria-hidden="true"></i></button>
                                        </form>
                                    @else
                                        @if ($rowActionsView)
                                            @include($rowActionsView, ['record' => $record])
                                        @endif
                                        @if ($canEdit)
                                            <a class="topbar-icon-btn inline-flex size-10 items-center justify-center text-primary" href="{{ route($routePrefix.'Edit', $record) }}" aria-label="Sửa" title="Sửa"><i class="ph ph-pencil-simple text-lg" aria-hidden="true"></i></a>
                                        @endif
                                        @if ($canDelete)
                                            <form method="POST" action="{{ route($routePrefix.'Destroy', $record) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="topbar-icon-btn inline-flex size-10 items-center justify-center text-danger" aria-label="Chuyển vào thùng rác" title="Chuyển vào thùng rác"><i class="ph ph-trash text-lg" aria-hidden="true"></i></button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="px-4 py-8 text-center text-muted" colspan="{{ $columnCount }}">Chưa có {{ $itemLabel }} nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle px-4 py-3 sm:px-5">
            {{ $records->onEachSide(1)->links('backend.partials.pagination') }}
            <p class="text-sm text-muted">{{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} / {{ $records->total() }} {{ $itemLabel }}</p>
        </div>
    </section>
</div>
@if ($canReorder && ! $isTrash)
    <form data-sort-form="{{ $module }}" method="POST" action="{{ route($routePrefix.'Reorder', $persistent) }}" hidden>
        @csrf
        @method('PATCH')
        <input type="hidden" name="moved_id">
        <input type="hidden" name="target_id">
        <input type="hidden" name="place_after">
    </form>
@endif
@endsection
