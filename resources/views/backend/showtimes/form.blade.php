@extends('backend.layouts.main')

@php
    $indexUrl = route('showtimesIndex', ['date' => $showtime->starts_at?->format('Y-m-d')]);
    $startsAt = old('starts_at', $showtime->starts_at?->format('Y-m-d\TH:i'));
@endphp

@section('title', $showtime->exists ? 'Sửa suất chiếu' : 'Thêm suất chiếu')

@section('header-actions')
    <a class="inline-flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle" href="{{ $indexUrl }}">
        <i class="ph ph-x" aria-hidden="true"></i> Hủy
    </a>
    <button type="submit" form="showtime-form" class="inline-flex items-center gap-2 rounded-lg bg-primary px-3 py-2 text-sm text-white">
        <i class="ph ph-floppy-disk" aria-hidden="true"></i> Lưu
    </button>
@endsection

@section('content')
<div class="mx-auto w-full max-w-[900px] p-4 sm:p-5 lg:p-6">
    <nav aria-label="Đường dẫn" class="flex items-center gap-2 text-xs text-muted">
        <a class="hover:text-heading" href="{{ $indexUrl }}">Lịch chiếu</a>
        <i class="ph ph-caret-right" aria-hidden="true"></i>
        <span aria-current="page">@yield('title')</span>
    </nav>
    <h1 class="mb-5 mt-1.5 text-2xl font-semibold tracking-tighter text-heading">@yield('title')</h1>

    <form id="showtime-form" method="POST" class="grid gap-4 rounded-2xl border border-border bg-surface p-4 sm:grid-cols-2 sm:p-5"
        action="{{ $showtime->exists ? route('showtimesUpdate', $showtime) : route('showtimesStore') }}">
        @csrf
        @if ($showtime->exists)
            @method('PUT')
        @endif

        <div class="grid gap-2 sm:col-span-2">
            <label for="showtime-movie">Phim</label>
            <select class="rounded-lg border border-border bg-bg px-3 py-2" id="showtime-movie" name="movie_id" required>
                <option value="">— Chọn phim —</option>
                @foreach ($movies as $movie)
                    <option value="{{ $movie->id }}" data-duration="{{ $movie->duration }}" data-formats="{{ implode(',', $movie->supportedFormats()) }}"
                        @selected((string) old('movie_id', $showtime->movie_id) === (string) $movie->id)>
                        {{ $movie->translatedName() }} ({{ $movie->duration }} phút · {{ implode('/', $movie->supportedFormats()) }}{{ $movie->release_date ? ' · khởi chiếu '.$movie->release_date->format('d/m/Y') : '' }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="grid gap-2">
            <label for="showtime-room">Rạp · Phòng</label>
            <select class="rounded-lg border border-border bg-bg px-3 py-2" id="showtime-room" name="room_id" required>
                <option value="">— Chọn phòng —</option>
                @foreach ($roomsByCinema as $cinemaName => $rooms)
                    <optgroup label="{{ $cinemaName }}">
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}" data-formats="{{ implode(',', $room->supportedFormats()) }}"
                                @selected((string) old('room_id', $showtime->room_id) === (string) $room->id)>
                                {{ $room->translatedName() }} ({{ implode('/', $room->supportedFormats()) }})
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>

        <div class="grid gap-2">
            <label for="showtime-format">Định dạng</label>
            <select class="rounded-lg border border-border bg-bg px-3 py-2" id="showtime-format" name="format" required>
                @foreach ($formats as $value => $label)
                    <option value="{{ $value }}" @selected(old('format', $showtime->format) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="text-xs text-muted">Chỉ chọn được định dạng mà cả phim và phòng đều có.</p>
        </div>

        <div class="grid gap-2">
            <label for="showtime-starts-at">Giờ bắt đầu</label>
            <input class="rounded-lg border border-border bg-bg px-3 py-2" type="datetime-local" id="showtime-starts-at" name="starts_at"
                value="{{ $startsAt }}" step="300" required>
            <p class="text-xs text-muted" id="showtime-ends-at" aria-live="polite"></p>
        </div>

        <div class="grid gap-2">
            <label for="showtime-price">Giá vé (đ)</label>
            <input class="rounded-lg border border-border bg-bg px-3 py-2" type="number" id="showtime-price" name="price" min="0" step="1000"
                value="{{ old('price', $showtime->price) }}" placeholder="Để trống: lấy theo bảng giá">
            <p class="text-xs text-muted">Ghế VIP cộng thêm phụ phí của loại ghế khi bán vé.</p>
        </div>

        <div class="grid gap-2">
            <label for="showtime-status">Trạng thái</label>
            <select class="rounded-lg border border-border bg-bg px-3 py-2" id="showtime-status" name="status">
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected((int) old('status', $showtime->status) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </form>
</div>

<script>
    (() => {
        const cleaningMinutes = {{ \App\Models\Showtime::CLEANING_MINUTES }};
        const movie = document.getElementById('showtime-movie');
        const room = document.getElementById('showtime-room');
        const format = document.getElementById('showtime-format');
        const startsAt = document.getElementById('showtime-starts-at');
        const endsAt = document.getElementById('showtime-ends-at');
        const formatsOf = (select) => (select.selectedOptions[0]?.dataset.formats || '2D,3D').split(',');
        const pad = (value) => String(value).padStart(2, '0');

        const refresh = () => {
            const allowed = formatsOf(movie).filter((value) => formatsOf(room).includes(value));
            [...format.options].forEach((option) => { option.disabled = ! allowed.includes(option.value); });
            if (format.selectedOptions[0]?.disabled) {
                format.value = allowed[0] ?? '';
            }

            const duration = Number(movie.selectedOptions[0]?.dataset.duration || 0);
            if (! duration || ! startsAt.value) {
                endsAt.textContent = '';
                return;
            }
            const end = new Date(startsAt.value);
            end.setMinutes(end.getMinutes() + duration + cleaningMinutes);
            end.setMinutes(Math.ceil(end.getMinutes() / 5) * 5, 0, 0);
            endsAt.textContent = `Phòng trống lại lúc ${pad(end.getHours())}:${pad(end.getMinutes())} ${pad(end.getDate())}/${pad(end.getMonth() + 1)} (gồm ${cleaningMinutes} phút dọn phòng).`;
        };

        [movie, room, startsAt].forEach((input) => input.addEventListener('change', refresh));
        refresh();
    })();
</script>
@endsection
