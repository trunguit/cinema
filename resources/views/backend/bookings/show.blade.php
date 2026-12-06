@extends('backend.layouts.main')

@php
    /** @var \App\Models\Booking $booking */
    $showtime = $booking->showtime;
    $money = fn (int $amount): string => number_format($amount, 0, ',', '.').' đ';
    $code = strtoupper($booking->code);
@endphp

@section('title', 'Vé '.$code)

@section('header-actions')
    @if ($booking->isPaid() && ! $booking->isCheckedIn())
        <form method="POST" action="{{ route('bookingsCheckIn', $booking->id) }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-primary px-3 py-2 text-sm text-white">
                <i class="ph ph-ticket text-lg" aria-hidden="true"></i>
                <span>Xác nhận nhận vé</span>
            </button>
        </form>
    @endif
@endsection

@section('content')
    <div class="mx-auto w-full max-w-[1100px] p-4 sm:p-5 lg:p-6">
        <header class="mb-5">
            <nav aria-label="Đường dẫn">
                <ol class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
                    <li><a class="hover:text-heading" href="{{ route('dashboard') }}">Tổng quan</a></li>
                    <li aria-hidden="true"><i class="ph ph-caret-right"></i></li>
                    <li><a class="hover:text-heading" href="{{ route('bookingsIndex') }}">Đặt vé</a></li>
                    <li aria-hidden="true"><i class="ph ph-caret-right"></i></li>
                    <li class="font-medium text-heading" aria-current="page">{{ $code }}</li>
                </ol>
            </nav>
            <h1 class="mt-1.5 flex flex-wrap items-center gap-3 text-2xl font-semibold leading-tight tracking-tighter text-heading sm:text-[28px]">
                Vé {{ $code }} @include('backend.bookings.badge')
            </h1>
        </header>

        <div class="space-y-4">
            <section class="rounded-2xl border border-border bg-surface p-4 sm:p-5" aria-labelledby="booking-show-title">
                <h2 id="booking-show-title" class="mb-3 text-base font-semibold text-heading">Suất chiếu</h2>
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-muted">Phim</dt><dd class="font-medium text-heading">{{ $showtime->movie->translatedName() }} · {{ $showtime->format }}</dd></div>
                    <div><dt class="text-muted">Giờ chiếu</dt><dd class="font-medium text-heading">{{ $showtime->starts_at->format('H:i d/m/Y') }}</dd></div>
                    <div><dt class="text-muted">Rạp · Phòng</dt><dd>{{ $showtime->room->cinema?->translatedName() }} · {{ $showtime->room->translatedName() }}</dd></div>
                    <div><dt class="text-muted">Ghế</dt><dd class="font-medium text-heading">{{ $booking->seats->map(fn ($seat): string => $seat->seat_code.' ('.$seat->seat_type.')')->implode(', ') ?: '—' }}</dd></div>
                </dl>
            </section>

            <section class="rounded-2xl border border-border bg-surface p-4 sm:p-5" aria-labelledby="booking-customer-title">
                <h2 id="booking-customer-title" class="mb-3 text-base font-semibold text-heading">Khách hàng</h2>
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-muted">Họ tên</dt><dd>{{ $booking->customer_name ?? '—' }}</dd></div>
                    <div><dt class="text-muted">Điện thoại</dt><dd>{{ $booking->customer_phone ?? '—' }}</dd></div>
                    <div><dt class="text-muted">Email</dt><dd>{{ $booking->customer_email ?? '—' }}</dd></div>
                    <div><dt class="text-muted">Đặt lúc</dt><dd>{{ $booking->created_at->format('H:i:s d/m/Y') }}</dd></div>
                    <div><dt class="text-muted">Thanh toán lúc</dt><dd>{{ $booking->paid_at?->format('H:i:s d/m/Y') ?? '—' }}</dd></div>
                    <div><dt class="text-muted">Nhận vé lúc</dt><dd>{{ $booking->checked_in_at?->format('H:i:s d/m/Y') ?? '—' }}</dd></div>
                </dl>
            </section>

            <section class="rounded-2xl border border-border bg-surface" aria-labelledby="booking-lines-title">
                <h2 id="booking-lines-title" class="border-b border-border-subtle px-4 py-3.5 text-base font-semibold text-heading sm:px-5">Chi tiết đơn</h2>
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-subtle">
                            <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Mục</th>
                            <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Số lượng</th>
                            <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Đơn giá</th>
                            <th scope="col" class="eyebrow px-4 py-2.5 text-right text-muted">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($booking->seats as $seat)
                            <tr class="border-b border-border-subtle">
                                <td class="px-4 py-3">Ghế {{ $seat->seat_code }} · {{ $seat->seat_type }}</td>
                                <td class="px-4 py-3">1</td>
                                <td class="px-4 py-3">{{ $money($seat->price) }}</td>
                                <td class="px-4 py-3 text-right">{{ $money($seat->price) }}</td>
                            </tr>
                        @endforeach
                        @foreach ($booking->products as $line)
                            <tr class="border-b border-border-subtle">
                                <td class="px-4 py-3">{{ $line->name }}</td>
                                <td class="px-4 py-3">{{ $line->quantity }}</td>
                                <td class="px-4 py-3">{{ $money($line->price) }}</td>
                                <td class="px-4 py-3 text-right">{{ $money($line->lineTotal()) }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <th scope="row" colspan="3" class="px-4 py-3 text-right font-semibold text-heading">Tổng cộng</th>
                            <td class="px-4 py-3 text-right font-semibold text-heading">{{ $money($booking->total) }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section class="rounded-2xl border border-border bg-surface" aria-labelledby="booking-transfers-title">
                <h2 id="booking-transfers-title" class="border-b border-border-subtle px-4 py-3.5 text-base font-semibold text-heading sm:px-5">Chuyển khoản SePay</h2>
                @include('backend.bookings.transaction-table', ['transactions' => $booking->sepayTransactions, 'showBooking' => false])
            </section>
        </div>
    </div>
@endsection
