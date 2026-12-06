@extends('backend.layouts.main')

@php
    $indexUrl = route('showtimesIndex', ['date' => $sourceFrom->format('Y-m-d')]);
@endphp

@section('title', 'Sao chép lịch chiếu')

@section('header-actions')
    <a class="inline-flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle" href="{{ $indexUrl }}">
        <i class="ph ph-x" aria-hidden="true"></i> Hủy
    </a>
    <button type="submit" form="showtime-copy-form" class="inline-flex items-center gap-2 rounded-lg bg-primary px-3 py-2 text-sm text-white">
        <i class="ph ph-copy" aria-hidden="true"></i> Sao chép
    </button>
@endsection

@section('content')
<div class="mx-auto w-full max-w-[720px] p-4 sm:p-5 lg:p-6">
    <nav aria-label="Đường dẫn" class="flex items-center gap-2 text-xs text-muted">
        <a class="hover:text-heading" href="{{ $indexUrl }}">Lịch chiếu</a>
        <i class="ph ph-caret-right" aria-hidden="true"></i>
        <span aria-current="page">@yield('title')</span>
    </nav>
    <h1 class="mt-1.5 text-2xl font-semibold tracking-tighter text-heading">@yield('title')</h1>
    <p class="mb-5 mt-1 text-sm text-muted">
        Chép mọi suất của các ngày nguồn sang cùng giờ, cùng phòng ở các ngày đích. Bản sao ở trạng thái nháp,
        giá lấy theo bảng giá hiện tại. Suất trùng giờ hoặc phim đã ẩn sẽ được bỏ qua.
    </p>

    <form id="showtime-copy-form" method="POST" action="{{ route('showtimesCopyStore') }}"
        class="grid gap-4 rounded-2xl border border-border bg-surface p-4 sm:grid-cols-2 sm:p-5">
        @csrf
        <div class="grid gap-2">
            <label for="copy-source">Chép từ ngày</label>
            <input class="rounded-lg border border-border bg-bg px-3 py-2" type="date" id="copy-source" name="source_from"
                value="{{ old('source_from', $sourceFrom->format('Y-m-d')) }}" required>
        </div>
        <div class="grid gap-2">
            <label for="copy-target">Sang ngày</label>
            <input class="rounded-lg border border-border bg-bg px-3 py-2" type="date" id="copy-target" name="target_from"
                value="{{ old('target_from', $targetFrom->format('Y-m-d')) }}" required>
        </div>
        <div class="grid gap-2">
            <label for="copy-days">Số ngày</label>
            <input class="rounded-lg border border-border bg-bg px-3 py-2" type="number" id="copy-days" name="days" min="1" max="14"
                value="{{ old('days', 7) }}" required>
            <p class="text-xs text-muted">7 = chép cả tuần.</p>
        </div>
        <div class="grid gap-2">
            <label for="copy-cinema">Rạp</label>
            <select class="rounded-lg border border-border bg-bg px-3 py-2" id="copy-cinema" name="cinema_id">
                <option value="">Tất cả rạp</option>
                @foreach ($cinemas as $cinema)
                    <option value="{{ $cinema->id }}" @selected((string) old('cinema_id', $cinemaId) === (string) $cinema->id)>{{ $cinema->translatedName() }}</option>
                @endforeach
            </select>
        </div>
    </form>
</div>
@endsection
