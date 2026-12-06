@extends('backend.layouts.main')

@php
    $indexUrl = route('showtimesIndex', ['date' => $dateFrom->format('Y-m-d')]);
    $selectedRooms = array_map('strval', (array) old('room_ids', []));
@endphp

@section('title', 'Tạo suất chiếu hàng loạt')

@section('header-actions')
    <a class="inline-flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle" href="{{ $indexUrl }}">
        <i class="ph ph-x" aria-hidden="true"></i> Hủy
    </a>
    <button type="submit" form="showtime-bulk-form" class="inline-flex items-center gap-2 rounded-lg bg-primary px-3 py-2 text-sm text-white">
        <i class="ph ph-lightning" aria-hidden="true"></i> Tạo suất chiếu
    </button>
@endsection

@section('content')
<div class="mx-auto w-full max-w-[1100px] p-4 sm:p-5 lg:p-6">
    <nav aria-label="Đường dẫn" class="flex items-center gap-2 text-xs text-muted">
        <a class="hover:text-heading" href="{{ $indexUrl }}">Lịch chiếu</a>
        <i class="ph ph-caret-right" aria-hidden="true"></i>
        <span aria-current="page">@yield('title')</span>
    </nav>
    <h1 class="mt-1.5 text-2xl font-semibold tracking-tighter text-heading">@yield('title')</h1>
    <p class="mb-5 mt-1 text-sm text-muted">
        Mỗi ngày × mỗi phòng × mỗi khung giờ tạo một suất. Suất nào trùng giờ, chưa tới ngày khởi chiếu hoặc sai định dạng
        sẽ được bỏ qua và liệt kê lại sau khi tạo.
    </p>

    <form id="showtime-bulk-form" method="POST" action="{{ route('showtimesBulkStore') }}"
        class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_360px]">
        @csrf

        <section class="grid gap-4 rounded-2xl border border-border bg-surface p-4 sm:grid-cols-2 sm:p-5">
            <div class="grid gap-2 sm:col-span-2">
                <label for="bulk-movie">Phim</label>
                <select class="rounded-lg border border-border bg-bg px-3 py-2" id="bulk-movie" name="movie_id" required>
                    <option value="">— Chọn phim —</option>
                    @foreach ($movies as $movie)
                        <option value="{{ $movie->id }}" data-duration="{{ $movie->duration }}" data-formats="{{ implode(',', $movie->supportedFormats()) }}"
                            @selected((string) old('movie_id') === (string) $movie->id)>
                            {{ $movie->translatedName() }} ({{ $movie->duration }} phút · {{ implode('/', $movie->supportedFormats()) }}{{ $movie->release_date ? ' · khởi chiếu '.$movie->release_date->format('d/m/Y') : '' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid gap-2">
                <label for="bulk-format">Định dạng</label>
                <select class="rounded-lg border border-border bg-bg px-3 py-2" id="bulk-format" name="format" required>
                    @foreach ($formats as $value => $label)
                        <option value="{{ $value }}" @selected(old('format', '2D') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid gap-2">
                <label for="bulk-status">Trạng thái</label>
                <select class="rounded-lg border border-border bg-bg px-3 py-2" id="bulk-status" name="status">
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected((int) old('status', 0) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid gap-2">
                <label for="bulk-date-from">Từ ngày</label>
                <input class="rounded-lg border border-border bg-bg px-3 py-2" type="date" id="bulk-date-from" name="date_from"
                    value="{{ old('date_from', $dateFrom->format('Y-m-d')) }}" required>
            </div>

            <div class="grid gap-2">
                <label for="bulk-date-to">Đến ngày</label>
                <input class="rounded-lg border border-border bg-bg px-3 py-2" type="date" id="bulk-date-to" name="date_to"
                    value="{{ old('date_to', $dateTo->format('Y-m-d')) }}" required>
                <p class="text-xs text-muted">Tối đa 14 ngày mỗi lần.</p>
            </div>

            <div class="grid gap-2 sm:col-span-2">
                <label for="bulk-times">Khung giờ</label>
                <input class="rounded-lg border border-border bg-bg px-3 py-2" type="text" id="bulk-times" name="time_slots"
                    value="{{ old('time_slots', '09:00, 12:00, 15:00, 18:00, 21:00') }}" placeholder="09:00, 13:30, 19:00" required>
                <p class="text-xs text-muted" id="bulk-hint" aria-live="polite">Các giờ cách nhau bằng dấu phẩy.</p>
            </div>

            <div class="grid gap-2 sm:col-span-2">
                <label for="bulk-price">Giá vé (đ)</label>
                <input class="rounded-lg border border-border bg-bg px-3 py-2" type="number" id="bulk-price" name="price" min="0" step="1000"
                    value="{{ old('price') }}" placeholder="Để trống: lấy theo bảng giá (ngày thường / cuối tuần)">
            </div>
        </section>

        <section class="rounded-2xl border border-border bg-surface" aria-labelledby="bulk-rooms-title">
            <h2 id="bulk-rooms-title" class="border-b border-border-subtle px-4 py-3.5 font-semibold text-heading sm:px-5">Phòng chiếu</h2>
            <div class="grid max-h-[520px] gap-4 overflow-y-auto p-4 sm:p-5">
                @foreach ($roomsByCinema as $cinemaName => $rooms)
                    <fieldset class="grid gap-2">
                        <legend class="mb-1 text-sm font-semibold">{{ $cinemaName }}</legend>
                        @foreach ($rooms as $room)
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" class="size-4 accent-primary" name="room_ids[]" value="{{ $room->id }}"
                                    data-formats="{{ implode(',', $room->supportedFormats()) }}"
                                    @checked(in_array((string) $room->id, $selectedRooms, true))>
                                {{ $room->translatedName() }} <span class="text-xs text-muted">({{ implode('/', $room->supportedFormats()) }})</span>
                            </label>
                        @endforeach
                    </fieldset>
                @endforeach
            </div>
        </section>
    </form>
</div>

<script>
    (() => {
        const cleaningMinutes = {{ \App\Models\Showtime::CLEANING_MINUTES }};
        const movie = document.getElementById('bulk-movie');
        const format = document.getElementById('bulk-format');
        const times = document.getElementById('bulk-times');
        const hint = document.getElementById('bulk-hint');
        const rooms = [...document.querySelectorAll('input[name="room_ids[]"]')];
        const pad = (value) => String(value).padStart(2, '0');

        const refresh = () => {
            const movieFormats = (movie.selectedOptions[0]?.dataset.formats || '2D,3D').split(',');
            [...format.options].forEach((option) => { option.disabled = ! movieFormats.includes(option.value); });
            if (format.selectedOptions[0]?.disabled) {
                format.value = movieFormats[0];
            }
            rooms.forEach((room) => {
                const canShow = room.dataset.formats.split(',').includes(format.value);
                room.disabled = ! canShow;
                if (! canShow) {
                    room.checked = false;
                }
            });

            const duration = Number(movie.selectedOptions[0]?.dataset.duration || 0);
            const slots = times.value.split(/[\s,;]+/).filter(Boolean);
            if (! duration || ! slots.length) {
                hint.textContent = 'Các giờ cách nhau bằng dấu phẩy.';
                return;
            }
            hint.textContent = 'Phòng trống lại: ' + slots.map((slot) => {
                const [hours, minutes] = slot.split(':').map(Number);
                if (Number.isNaN(hours) || Number.isNaN(minutes)) {
                    return slot + ' → ?';
                }
                let end = hours * 60 + minutes + duration + cleaningMinutes;
                end = Math.ceil(end / 5) * 5;
                return `${slot} → ${pad(Math.floor(end / 60) % 24)}:${pad(end % 60)}`;
            }).join(', ');
        };

        [movie, format].forEach((input) => input.addEventListener('change', refresh));
        times.addEventListener('input', refresh);
        refresh();
    })();
</script>
@endsection
