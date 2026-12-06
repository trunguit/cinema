@php
    /*
     * Day axis: 06:00 to 03:00 the next morning, so late shows still fit.
     */
    $axisStart = $date->setTime(6, 0);
    $axisMinutes = 21 * 60;
    $percent = fn (float $minutes): string => number_format(max(0, min(100, $minutes / $axisMinutes * 100)), 3, '.', '');
    $palette = ['#2563eb', '#16a34a', '#d97706', '#db2777', '#7c3aed', '#0891b2', '#dc2626', '#4d7c0f'];
    $roomsByCinema = $rooms->groupBy(fn ($room) => $room->cinema->translatedName());
@endphp

@push('styles')
<style>
    .tl { min-width: 1100px; }
    .tl-row { display: grid; grid-template-columns: 180px 1fr; align-items: center; border-bottom: 1px solid var(--color-border-subtle, #eee); }
    .tl-track { position: relative; height: 46px; background-image: repeating-linear-gradient(to right, transparent 0, transparent calc(100% / 21 - 1px), rgba(127,127,127,.18) calc(100% / 21 - 1px), rgba(127,127,127,.18) calc(100% / 21)); }
    .tl-axis { position: relative; height: 22px; }
    .tl-tick { position: absolute; top: 0; transform: translateX(-50%); font-size: 11px; color: #888; }
    .tl-bar { position: absolute; top: 6px; bottom: 6px; display: flex; overflow: hidden; border-radius: 6px; color: #fff; font-size: 11px; line-height: 1.2; text-decoration: none; }
    .tl-bar.is-draft { opacity: .6; outline: 2px dashed rgba(0,0,0,.35); outline-offset: -2px; }
    .tl-movie { flex: 1 1 auto; min-width: 0; padding: 4px 6px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tl-cleaning { flex: 0 0 auto; background: repeating-linear-gradient(45deg, rgba(255,255,255,.35) 0 4px, transparent 4px 8px); }
</style>
@endpush

<div class="min-w-0 overflow-x-auto p-4 sm:p-5">
    @if ($rooms->isEmpty())
        <p class="py-8 text-center text-muted">Chưa có phòng chiếu nào.</p>
    @else
        <div class="tl">
            <div class="tl-row" style="border: 0">
                <div></div>
                <div class="tl-axis" aria-hidden="true">
                    @for ($hour = 0; $hour <= 21; $hour += 1)
                        <span class="tl-tick" style="left: {{ $percent($hour * 60) }}%">{{ sprintf('%02d', ($hour + 6) % 24) }}h</span>
                    @endfor
                </div>
            </div>

            @foreach ($roomsByCinema as $cinemaName => $cinemaRooms)
                <h3 class="mt-3 py-2 text-sm font-semibold text-heading">{{ $cinemaName }}</h3>
                @foreach ($cinemaRooms as $room)
                    <div class="tl-row">
                        <div class="flex items-center justify-between gap-2 pr-3 text-sm">
                            <span>
                                {{ $room->translatedName() }}
                                <span class="text-xs text-muted">{{ implode('/', $room->supportedFormats()) }}</span>
                            </span>
                            <a class="topbar-icon-btn inline-flex size-8 items-center justify-center text-primary" title="Thêm suất vào phòng này" aria-label="Thêm suất vào {{ $room->translatedName() }}"
                                href="{{ route('showtimesCreate', ['date' => $date->format('Y-m-d'), 'room_id' => $room->id]) }}">
                                <i class="ph ph-plus" aria-hidden="true"></i>
                            </a>
                        </div>
                        <div class="tl-track">
                            @foreach ($room->showtimes as $showtime)
                                @php
                                    $offset = $axisStart->diffInMinutes($showtime->starts_at, false);
                                    $total = $showtime->starts_at->diffInMinutes($showtime->ends_at);
                                    $cleaning = max(0, $total - (int) $showtime->movie->duration);
                                    $label = $showtime->starts_at->format('H:i').'–'.$showtime->ends_at->format('H:i').' '.$showtime->movie->translatedName().' ('.$showtime->format.')';
                                    $isDraft = $showtime->status !== \App\Models\Showtime::STATUS_PUBLISHED;
                                @endphp
                                <a @class(['tl-bar', 'is-draft' => $isDraft])
                                    href="{{ $showtime->hasStarted() ? '#' : route('showtimesEdit', $showtime) }}"
                                    style="left: {{ $percent($offset) }}%; width: {{ $percent(min($total, $axisMinutes - $offset)) }}%; background: {{ $palette[$showtime->movie_id % count($palette)] }}"
                                    title="{{ $label }}{{ $isDraft ? ' · Nháp' : '' }} · phòng trống lúc {{ $showtime->ends_at->format('H:i') }}">
                                    <span class="tl-movie">{{ $showtime->starts_at->format('H:i') }} {{ $showtime->movie->translatedName() }}</span>
                                    <span class="tl-cleaning" style="width: {{ $total > 0 ? number_format($cleaning / $total * 100, 2, '.', '') : 0 }}%" aria-hidden="true"></span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @endforeach
            <p class="mt-3 text-xs text-muted">Phần sọc ở cuối mỗi suất là {{ \App\Models\Showtime::CLEANING_MINUTES }} phút dọn phòng. Viền nét đứt: suất nháp, chưa công bố.</p>
        </div>
    @endif
</div>
