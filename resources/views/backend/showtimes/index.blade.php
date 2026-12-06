@extends('backend.layouts.main')

@php
    $query = array_filter(['cinema_id' => $filters['cinema_id'] ?? null, 'movie_id' => $filters['movie_id'] ?? null, 'view' => $isTimeline ? 'timeline' : null]);
    $dayQuery = [...$query, 'date' => $date->format('Y-m-d')];
    $total = $isTimeline ? $rooms->sum(fn ($room) => $room->showtimes->count()) : $showtimes->count();
    $skipped = session('skipped', []);
    $weekdays = ['', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'Chủ nhật'];
@endphp

@section('title', 'Lịch chiếu')

@section('header-actions')
    <a class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle"
        href="{{ route('ticketPricesIndex') }}">
        <i class="ph ph-tag text-lg" aria-hidden="true"></i>
        <span>Bảng giá vé</span>
    </a>
    <a class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle"
        href="{{ route('showtimesCopyCreate', array_filter(['date' => $date->format('Y-m-d'), 'cinema_id' => $filters['cinema_id'] ?? null])) }}">
        <i class="ph ph-copy text-lg" aria-hidden="true"></i>
        <span>Sao chép lịch</span>
    </a>
    <a class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle"
        href="{{ route('showtimesBulkCreate', ['date' => $date->format('Y-m-d')]) }}">
        <i class="ph ph-lightning text-lg" aria-hidden="true"></i>
        <span>Tạo hàng loạt</span>
    </a>
    <a class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-primary px-3 py-2 text-sm text-white"
        href="{{ route('showtimesCreate', ['date' => $date->format('Y-m-d'), 'movie_id' => $filters['movie_id'] ?? null]) }}">
        <i class="ph ph-plus text-lg" aria-hidden="true"></i>
        <span>Thêm suất chiếu</span>
    </a>
@endsection

@section('content')
<div class="mx-auto w-full max-w-[1600px] p-4 sm:p-5 lg:p-6">
    <header class="mb-5">
        <nav aria-label="Đường dẫn">
            <ol class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
                <li><a class="hover:text-heading" href="{{ route('dashboard') }}">Tổng quan</a></li>
                <li aria-hidden="true"><i class="ph ph-caret-right"></i></li>
                <li class="font-medium text-heading" aria-current="page">Lịch chiếu</li>
            </ol>
        </nav>
        <h1 class="mt-1.5 text-2xl font-semibold leading-tight tracking-tighter text-heading sm:text-[28px]">
            Lịch chiếu · {{ $weekdays[$date->dayOfWeekIso] }}, {{ $date->format('d/m/Y') }}
        </h1>
    </header>

    @if ($skipped)
        <section class="mb-4 rounded-2xl border border-border bg-surface" aria-labelledby="showtimes-skipped-title">
            <details>
                <summary class="cursor-pointer px-4 py-3.5 font-semibold text-danger sm:px-5" id="showtimes-skipped-title">
                    Bỏ qua {{ count($skipped) }} suất — bấm để xem lý do
                </summary>
                <ul class="grid gap-1 border-t border-border-subtle px-4 py-3 text-sm sm:px-5">
                    @foreach ($skipped as $item)
                        <li><strong>{{ $item['starts_at'] }}</strong> · {{ $item['room'] }} — {{ $item['reason'] }}</li>
                    @endforeach
                </ul>
            </details>
        </section>
    @endif

    <section class="flex flex-col rounded-2xl border border-border bg-surface" aria-labelledby="showtimes-title">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border-subtle px-4 py-3.5 sm:px-5">
            <div class="flex items-center gap-2">
                <a class="topbar-icon-btn inline-flex size-10 items-center justify-center" title="Ngày trước" aria-label="Ngày trước"
                    href="{{ route('showtimesIndex', [...$query, 'date' => $date->subDay()->format('Y-m-d')]) }}">
                    <i class="ph ph-caret-left text-lg" aria-hidden="true"></i>
                </a>
                <a class="rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle"
                    href="{{ route('showtimesIndex', $query) }}">Hôm nay</a>
                <a class="topbar-icon-btn inline-flex size-10 items-center justify-center" title="Ngày sau" aria-label="Ngày sau"
                    href="{{ route('showtimesIndex', [...$query, 'date' => $date->addDay()->format('Y-m-d')]) }}">
                    <i class="ph ph-caret-right text-lg" aria-hidden="true"></i>
                </a>
                <h2 id="showtimes-title" class="ml-2 text-base font-semibold text-heading">{{ $total }} suất</h2>
                <div class="ml-2 inline-flex rounded-lg border border-border p-0.5 text-sm" role="group" aria-label="Kiểu xem">
                    <a @class(['rounded-md px-3 py-1.5', 'bg-primary text-white' => ! $isTimeline]) @if (! $isTimeline) aria-current="page" @endif
                        href="{{ route('showtimesIndex', [...$dayQuery, 'view' => null]) }}">Danh sách</a>
                    <a @class(['rounded-md px-3 py-1.5', 'bg-primary text-white' => $isTimeline]) @if ($isTimeline) aria-current="page" @endif
                        href="{{ route('showtimesIndex', [...$dayQuery, 'view' => 'timeline']) }}">Dòng thời gian</a>
                </div>
            </div>
            <form method="GET" action="{{ route('showtimesIndex') }}" class="flex flex-wrap items-center gap-2">
                @if ($isTimeline)
                    <input type="hidden" name="view" value="timeline">
                @endif
                <label class="sr-only" for="showtimes-date">Ngày</label>
                <input class="h-10 rounded-xl border border-border bg-subtle px-3 text-sm" id="showtimes-date" type="date" name="date" value="{{ $date->format('Y-m-d') }}">
                <label class="sr-only" for="showtimes-cinema">Rạp</label>
                <select class="h-10 rounded-xl border border-border bg-subtle px-3 text-sm" id="showtimes-cinema" name="cinema_id">
                    <option value="">Tất cả rạp</option>
                    @foreach ($cinemas as $cinema)
                        <option value="{{ $cinema->id }}" @selected((string) ($filters['cinema_id'] ?? '') === (string) $cinema->id)>{{ $cinema->translatedName() }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="showtimes-movie">Phim</label>
                <select class="h-10 rounded-xl border border-border bg-subtle px-3 text-sm" id="showtimes-movie" name="movie_id">
                    <option value="">Tất cả phim</option>
                    @foreach ($movies as $movie)
                        <option value="{{ $movie->id }}" @selected((string) ($filters['movie_id'] ?? '') === (string) $movie->id)>{{ $movie->translatedName() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle">Lọc</button>
            </form>
        </div>

        @if ($isTimeline)
            @include('backend.showtimes.timeline')
        @else
        <div class="min-w-0 overflow-x-auto">
            <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-border-subtle bg-subtle">
                        <th class="eyebrow px-4 py-2.5 text-muted" scope="col">Giờ chiếu</th>
                        <th class="eyebrow px-4 py-2.5 text-muted" scope="col">Phim</th>
                        <th class="eyebrow px-4 py-2.5 text-muted" scope="col">Định dạng</th>
                        <th class="eyebrow px-4 py-2.5 text-muted" scope="col">Rạp · Phòng</th>
                        <th class="eyebrow px-4 py-2.5 text-muted" scope="col">Phòng trống lúc</th>
                        <th class="eyebrow px-4 py-2.5 text-muted" scope="col">Giá vé</th>
                        <th class="eyebrow px-4 py-2.5 text-muted text-center" scope="col">Công bố</th>
                        <th class="eyebrow px-4 py-2.5 text-muted" scope="col">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($showtimes as $showtime)
                        @php($started = $showtime->hasStarted())
                        <tr @class(['border-b border-border-subtle transition-colors hover:bg-subtle', 'text-muted' => $started])>
                            <th class="px-4 py-3 font-semibold text-heading" scope="row">{{ $showtime->starts_at->format('H:i') }}</th>
                            <td class="px-4 py-3">
                                {{ $showtime->movie->translatedName() }}
                                <span class="text-xs text-muted">· {{ $showtime->movie->duration }} phút · {{ $showtime->movie->rating }}</span>
                            </td>
                            <td class="px-4 py-3">{{ $showtime->format }}</td>
                            <td class="px-4 py-3">{{ $showtime->room->cinema?->translatedName() }} · {{ $showtime->room->translatedName() }}</td>
                            <td class="px-4 py-3">{{ $showtime->ends_at->format('H:i') }}</td>
                            <td class="px-4 py-3">{{ number_format($showtime->price, 0, ',', '.') }} đ</td>
                            <td class="px-4 py-3 text-center">
                                <form method="POST" action="{{ route('showtimesUpdateStatus', $showtime) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ \App\Models\Showtime::STATUS_DRAFT }}">
                                    <input type="checkbox" class="size-4 accent-primary cursor-pointer" name="status"
                                        value="{{ \App\Models\Showtime::STATUS_PUBLISHED }}" aria-label="Công bố"
                                        @checked($showtime->status === \App\Models\Showtime::STATUS_PUBLISHED)
                                        onchange="this.form.requestSubmit()">
                                </form>
                            </td>
                            <td class="px-4 py-3">
                                @if ($started)
                                    <span class="text-xs">Đã chiếu</span>
                                @else
                                    <div class="flex flex-wrap items-center gap-3">
                                        <a class="topbar-icon-btn inline-flex size-10 items-center justify-center text-primary" href="{{ route('showtimesEdit', $showtime) }}" aria-label="Sửa" title="Sửa"><i class="ph ph-pencil-simple text-lg" aria-hidden="true"></i></a>
                                        <form method="POST" action="{{ route('showtimesDestroy', $showtime) }}" onsubmit="return confirm('Xóa suất chiếu này?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="topbar-icon-btn inline-flex size-10 items-center justify-center text-danger" aria-label="Xóa" title="Xóa"><i class="ph ph-trash text-lg" aria-hidden="true"></i></button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="px-4 py-8 text-center text-muted" colspan="8">Chưa có suất chiếu nào trong ngày này.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @endif
    </section>
</div>
@endsection
