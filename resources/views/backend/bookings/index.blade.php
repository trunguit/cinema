@extends('backend.layouts.main')

@php
    $money = fn (int $amount): string => number_format($amount, 0, ',', '.').' đ';
@endphp

@section('title', 'Đặt vé')

@section('header-actions')
    <a class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle"
        href="{{ route('bookingsTransactions', ['status' => \App\Models\SepayTransaction::STATUS_UNMATCHED]) }}">
        <i class="ph ph-bank text-lg" aria-hidden="true"></i>
        <span>Giao dịch SePay</span>
    </a>
@endsection

@section('content')
    <div class="mx-auto w-full max-w-[1600px] p-4 sm:p-5 lg:p-6">
        <header class="mb-5">
            <nav aria-label="Đường dẫn">
                <ol class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
                    <li><a class="hover:text-heading" href="{{ route('dashboard') }}">Tổng quan</a></li>
                    <li aria-hidden="true"><i class="ph ph-caret-right"></i></li>
                    <li class="font-medium text-heading" aria-current="page">@yield('title')</li>
                </ol>
            </nav>
            <h1 class="mt-1.5 text-2xl font-semibold leading-tight tracking-tighter text-heading sm:text-[28px]">@yield('title')</h1>
        </header>

        <section class="flex flex-col rounded-2xl border border-border bg-surface" aria-labelledby="bookings-title">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border-subtle px-4 py-3.5 sm:px-5">
                <h2 id="bookings-title" class="text-base font-semibold text-heading">{{ $bookings->total() }} đơn</h2>
                <form method="GET" role="search" action="{{ route('bookingsIndex') }}" class="flex flex-wrap items-center gap-2">
                    <div class="relative">
                        <label for="booking-search" class="sr-only">Mã vé, tên, email hoặc số điện thoại</label>
                        <i class="ph ph-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" aria-hidden="true"></i>
                        <input class="h-10 w-full rounded-xl border border-border bg-subtle pl-9 pr-3 text-sm" id="booking-search"
                            name="keyword" type="search" value="{{ $filters['keyword'] ?? '' }}" placeholder="Mã vé, tên, SĐT, email" maxlength="100">
                    </div>
                    <label class="sr-only" for="booking-status">Trạng thái</label>
                    <select class="h-10 rounded-xl border border-border bg-subtle px-3 text-sm" id="booking-status" name="status">
                        <option value="">Tất cả trạng thái</option>
                        @foreach (\App\Models\Booking::STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected((string) ($filters['status'] ?? '') === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <label class="sr-only" for="booking-date">Ngày chiếu</label>
                    <input class="h-10 rounded-xl border border-border bg-subtle px-3 text-sm" id="booking-date" type="date" name="date" value="{{ $filters['date'] ?? '' }}" title="Ngày chiếu">
                    <button type="submit" class="rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle">Lọc</button>
                </form>
            </div>
            <div class="min-w-0 overflow-x-auto">
                <table class="w-full min-w-[1100px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-subtle">
                            <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Mã vé</th>
                            <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Phim · Suất chiếu</th>
                            <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Rạp · Phòng</th>
                            <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Ghế</th>
                            <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Khách hàng</th>
                            <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Tổng tiền</th>
                            <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Trạng thái</th>
                            <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Nhận vé</th>
                            <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Đặt lúc</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($bookings as $booking)
                            @php($showtime = $booking->showtime)
                            <tr class="border-b border-border-subtle transition-colors hover:bg-subtle">
                                <th scope="row" class="px-4 py-3 font-semibold text-heading">
                                    <a class="text-primary hover:underline" href="{{ route('bookingsShow', $booking->id) }}">{{ strtoupper($booking->code) }}</a>
                                </th>
                                <td class="px-4 py-3">
                                    {{ $showtime->movie->translatedName() }}
                                    <span class="block text-xs text-muted">{{ $showtime->starts_at->format('H:i d/m/Y') }} · {{ $showtime->format }}</span>
                                </td>
                                <td class="px-4 py-3">{{ $showtime->room->cinema?->translatedName() }} · {{ $showtime->room->translatedName() }}</td>
                                <td class="px-4 py-3">{{ $booking->seats->pluck('seat_code')->implode(', ') ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    {{ $booking->customer_name ?? '—' }}
                                    @if ($booking->customer_phone)
                                        <span class="block text-xs text-muted">{{ $booking->customer_phone }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-medium text-heading">{{ $money($booking->total) }}</td>
                                <td class="px-4 py-3">@include('backend.bookings.badge')</td>
                                <td class="px-4 py-3">
                                    @if ($booking->isCheckedIn())
                                        <span class="text-success">{{ $booking->checked_in_at->format('H:i d/m') }}</span>
                                    @elseif ($booking->isPaid())
                                        <form method="POST" action="{{ route('bookingsCheckIn', $booking->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-border px-3 py-1.5 text-xs hover:bg-subtle">Xác nhận nhận vé</button>
                                        </form>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-muted">{{ $booking->created_at->format('H:i d/m/Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-4 py-8 text-center text-muted">Chưa có đơn đặt vé nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle px-4 py-3 sm:px-5">
                {{ $bookings->onEachSide(1)->links('backend.partials.pagination') }}
                <p class="text-sm text-muted">{{ $bookings->firstItem() ?? 0 }}–{{ $bookings->lastItem() ?? 0 }} / {{ $bookings->total() }} đơn</p>
            </div>
        </section>
    </div>
@endsection
