@extends('frontend.layouts.main')

@php
    /** @var \App\Models\Booking $booking */
    /** @var \App\Models\Showtime $showtime */
    $movie = $showtime->movie;
    $movieName = $movie->translatedName($language);
    $money = fn (int $amount): string => number_format($amount, 0, ',', '.').'đ';
    $paid = $booking->isPaid();
    $seatCount = $booking->seats->count();
@endphp

@section('title', ($paid ? 'Đặt vé thành công' : 'Thanh toán').' · '.$movieName)

@section('content')
    <!-- ==========Banner-Section========== -->
    <section class="details-banner hero-area bg_img seat-plan-banner" data-background="{{ asset('frontend/assets/images/banner/banner04.jpg') }}">
        <div class="container">
            <div class="details-banner-wrapper">
                <div class="details-banner-content style-two">
                    <h3 class="title">{{ $movieName }}</h3>
                    <div class="tags">
                        <span>{{ $showtime->room->cinema->translatedName($language) }}</span>
                        <span>{{ $showtime->room->translatedName($language) }} · {{ $showtime->format }}</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ==========Checkout========== -->
    <div class="movie-facility booking-checkout padding-bottom padding-top">
        <div class="container" @unless ($paid) data-checkout data-seconds-left="{{ $booking->secondsLeft() }}" @endunless>
            @if (session('status'))
                <div class="booking-alert booking-alert-success" role="status">{{ session('status') }}</div>
            @endif

            <div class="row">
                <div class="col-lg-8">
                    @if ($paid)
                        <div class="checkout-widget">
                            <h5 class="title">Vé của bạn</h5>
                            <p class="booking-ticket-code">Mã đặt vé: <strong>{{ strtoupper($booking->code) }}</strong></p>
                            <dl class="booking-contact">
                                <dt>Họ tên</dt>
                                <dd>{{ $booking->customer_name }}</dd>
                                <dt>Email</dt>
                                <dd>{{ $booking->customer_email }}</dd>
                                <dt>Điện thoại</dt>
                                <dd>{{ $booking->customer_phone }}</dd>
                                <dt>Thanh toán lúc</dt>
                                <dd>{{ $booking->paid_at?->format('H:i, d/m/Y') }}</dd>
                            </dl>
                            <p class="mb-0">Vui lòng đưa mã đặt vé cho nhân viên tại quầy để nhận vé.</p>
                        </div>
                    @elseif (! $booking->hasContact())
                        <form method="POST" action="{{ route('booking.contact', $booking->code) }}" id="contact-form">
                            @csrf
                            <div class="checkout-widget checkout-contact">
                                <h5 class="title">Thông tin liên hệ</h5>
                                <div class="checkout-contact-form">
                                    <div class="form-group">
                                        <input type="text" name="customer_name" value="{{ old('customer_name') }}" placeholder="Họ và tên" maxlength="100" required autocomplete="name">
                                        @error('customer_name') <span class="booking-field-error">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="form-group">
                                        <input type="email" name="customer_email" value="{{ old('customer_email') }}" placeholder="Email nhận vé" required autocomplete="email">
                                        @error('customer_email') <span class="booking-field-error">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="form-group">
                                        <input type="tel" name="customer_phone" value="{{ old('customer_phone') }}" placeholder="Số điện thoại" required autocomplete="tel">
                                        @error('customer_phone') <span class="booking-field-error">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                                <div class="checkout-actions">
                                    <a href="{{ route('booking.products', $booking->code) }}" class="custom-button checkout-cancel">Quay lại</a>
                                    <button type="submit" class="custom-button">Tiếp tục thanh toán</button>
                                </div>
                            </div>
                        </form>
                    @else
                        <div class="checkout-widget checkout-contact">
                            <h5 class="title">Thông tin liên hệ</h5>
                            <dl class="booking-contact mb-0">
                                <dt>Họ tên</dt>
                                <dd>{{ $booking->customer_name }}</dd>
                                <dt>Email</dt>
                                <dd>{{ $booking->customer_email }}</dd>
                                <dt>Điện thoại</dt>
                                <dd>{{ $booking->customer_phone }}</dd>
                            </dl>
                        </div>

                        <div class="checkout-widget checkout-card mb-0" id="payment-qr">
                            <h5 class="title">Hình thức thanh toán</h5>
                            <ul class="payment-option">
                                <li class="active">
                                    <a href="#0">
                                        <i class="fas fa-qrcode booking-qr-icon" aria-hidden="true"></i>
                                        <span>Quét mã QR</span>
                                    </a>
                                </li>
                            </ul>

                            @if ($qr)
                                <div class="booking-qr">
                                    <img src="{{ $qr['image'] }}" alt="Mã QR chuyển khoản {{ $money($qr['amount']) }}" width="280" height="280">
                                    <dl class="booking-qr-info">
                                        <dt>Ngân hàng</dt>
                                        <dd>{{ $qr['bank'] }}</dd>
                                        <dt>Số tài khoản</dt>
                                        <dd>{{ $qr['account'] }}</dd>
                                        @if ($qr['account_name'])
                                            <dt>Chủ tài khoản</dt>
                                            <dd>{{ $qr['account_name'] }}</dd>
                                        @endif
                                        <dt>Số tiền</dt>
                                        <dd class="booking-qr-amount">{{ $money($qr['amount']) }}</dd>
                                        <dt>Nội dung</dt>
                                        <dd class="booking-qr-content">{{ $qr['content'] }}</dd>
                                    </dl>
                                </div>
                                <p class="notice">Mở ứng dụng ngân hàng, quét mã QR và giữ nguyên số tiền, nội dung chuyển khoản. Vé được xác nhận tự động ngay khi nhận được tiền.</p>
                                <p class="booking-payment-waiting" role="status" data-payment-status="{{ route('booking.status', $booking->code) }}">
                                    <i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Đang chờ thanh toán…
                                </p>
                            @else
                                <p class="booking-alert">Chưa cấu hình tài khoản nhận tiền (VIETQR_BANK, VIETQR_ACCOUNT trong .env).</p>
                            @endif

                            <div class="checkout-actions">
                                <a href="{{ route('booking.products', $booking->code) }}" class="custom-button checkout-cancel">Quay lại</a>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="col-lg-4">
                    @unless ($paid)
                        <div class="booking-summery bg-one booking-countdown-box">
                            @include('frontend.booking.countdown')
                        </div>
                    @endunless

                    <div class="booking-summery bg-one">
                        <h4 class="title">Tóm tắt đơn hàng</h4>
                        <ul>
                            <li>
                                <h6 class="subtitle">{{ $movieName }}</h6>
                                <span class="info">{{ $showtime->format }} · {{ $movie->rating }}</span>
                            </li>
                            <li>
                                <h6 class="subtitle"><span>{{ $showtime->room->cinema->translatedName($language) }}</span><span>{{ str_pad((string) $seatCount, 2, '0', STR_PAD_LEFT) }}</span></h6>
                                <div class="info"><span>{{ $showtime->starts_at->format('H:i, d/m/Y') }}</span> <span>Vé</span></div>
                                <div class="info"><span>{{ $showtime->room->translatedName($language) }}</span></div>
                                @foreach ($seatsByType as $type => $codes)
                                    <div class="info"><span>{{ $type }}: {{ implode(', ', $codes) }}</span></div>
                                @endforeach
                            </li>
                            <li>
                                <h6 class="subtitle mb-0"><span>Tiền vé</span><span>{{ $money($booking->seat_total) }}</span></h6>
                            </li>
                        </ul>
                        <ul class="side-shape">
                            <li>
                                <h6 class="subtitle"><span>Bắp nước</span><span>{{ $money($booking->product_total) }}</span></h6>
                                @forelse ($booking->products as $line)
                                    <span class="info"><span>{{ $line->quantity }} × {{ $line->name }}</span><span>{{ $money($line->lineTotal()) }}</span></span>
                                @empty
                                    <span class="info"><span>Không chọn</span></span>
                                @endforelse
                            </li>
                        </ul>
                    </div>
                    <div class="proceed-area text-center">
                        <h6 class="subtitle"><span>{{ $paid ? 'Đã thanh toán' : 'Số tiền thanh toán' }}</span><span>{{ $money($booking->total) }}</span></h6>
                        @unless ($paid)
                            <button type="submit" form="checkout-cancel-form" class="custom-button back-button">Hủy đặt vé</button>
                        @endunless
                    </div>
                </div>
            </div>
        </div>
    </div>

    @unless ($paid)
        <form method="POST" action="{{ route('booking.cancel', $booking->code) }}" id="checkout-cancel-form">
            @csrf
        </form>
    @endunless
@endsection
