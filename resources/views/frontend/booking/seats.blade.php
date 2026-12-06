@extends('frontend.layouts.main')

@php
    /** @var \App\Models\Showtime $showtime */
    $movieName = $showtime->movie->translatedName($language);
    $weekdays = ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'];
    $money = fn (int $amount): string => number_format($amount, 0, ',', '.').'đ';
    $seatImages = [
        'free' => asset('frontend/assets/images/movie/seat01-free.png'),
        'selected' => asset('frontend/assets/images/movie/seat01-booked.png'),
        'sold' => asset('frontend/assets/images/movie/seat01.png'),
    ];
@endphp

@section('title', 'Chọn ghế · '.$movieName)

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

    <!-- ==========Page-Title========== -->
    <section class="page-title bg-one">
        <div class="container">
            <div class="page-title-area">
                <div class="item md-order-1">
                    <a href="{{ $movieUrl ?? $homeUrl }}" class="custom-button back-button">
                        <i class="flaticon-double-right-arrows-angles"></i>Quay lại
                    </a>
                </div>
                <div class="item date-item">
                    <span class="date">{{ $weekdays[$showtime->starts_at->dayOfWeek] }}, {{ $showtime->starts_at->format('d/m/Y') }}</span>
                </div>
                <div class="item">
                    <h5 class="title">{{ $showtime->starts_at->format('H:i') }}</h5>
                    <p>Giờ chiếu</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ==========Seat-Plan========== -->
    <div class="seat-plan-section booking-seat-plan padding-bottom padding-top"
         data-booking
         data-max-seats="{{ $maxSeats }}"
         data-seat-free="{{ $seatImages['free'] }}"
         data-seat-selected="{{ $seatImages['selected'] }}">
        <div class="container">
            @error('seats')
                <div class="booking-alert" role="alert">{{ $message }}</div>
            @enderror
            @error('seat_ids')
                <div class="booking-alert" role="alert">{{ $message }}</div>
            @enderror

            <div class="screen-area">
                <h4 class="screen">Màn hình</h4>
                <div class="screen-thumb">
                    <img src="{{ asset('frontend/assets/images/movie/screen-thumb.png') }}" alt="Màn hình">
                </div>

                @forelse ($blocks as $block)
                    <h5 class="subtitle">{{ $block['type'] }} · {{ $money($block['price']) }}</h5>
                    <div class="screen-wrapper">
                        <ul class="seat-area">
                            @foreach ($block['rows'] as $row)
                                <li class="seat-line">
                                    <span>{{ $row['label'] }}</span>
                                    <ul class="seat--area">
                                        <li class="front-seat">
                                            <ul>
                                                @foreach ($row['seats'] as $seat)
                                                    @if ($seat['active'] && $seat['taken'])
                                                        <li class="single-seat seat-sold" title="{{ $seat['code'] }} · Đã có người đặt">
                                                            <img src="{{ $seatImages['sold'] }}" alt="{{ $seat['code'] }} đã có người đặt">
                                                        </li>
                                                    @elseif ($seat['active'])
                                                        <li @class(['single-seat', 'seat-available', 'seat-vip' => $block['vip']])
                                                            data-seat-id="{{ $seat['id'] }}"
                                                            data-seat-code="{{ $seat['code'] }}"
                                                            data-seat-price="{{ $block['price'] }}"
                                                            role="button" tabindex="0" aria-pressed="false"
                                                            title="{{ $seat['code'] }} · {{ $block['type'] }} · {{ $money($block['price']) }}">
                                                            <img src="{{ $seatImages['free'] }}" alt="{{ $seat['code'] }}">
                                                            <span class="sit-num">{{ $seat['code'] }}</span>
                                                        </li>
                                                    @else
                                                        <li class="single-seat seat-gap" aria-hidden="true">
                                                            <img src="{{ $seatImages['free'] }}" alt="">
                                                        </li>
                                                    @endif
                                                @endforeach
                                            </ul>
                                        </li>
                                    </ul>
                                    <span>{{ $row['label'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="text-center">Phòng chiếu này chưa có sơ đồ ghế.</p>
                @endforelse

                @if ($blocks)
                    <ul class="seat-legend">
                        <li><img src="{{ $seatImages['free'] }}" alt="">Ghế thường</li>
                        <li class="seat-vip"><img src="{{ $seatImages['free'] }}" alt="">Ghế VIP</li>
                        <li><img src="{{ $seatImages['selected'] }}" alt="">Đang chọn</li>
                        <li><img src="{{ $seatImages['sold'] }}" alt="">Đã bán</li>
                    </ul>
                @endif
            </div>

            <form method="POST" action="{{ route('booking.hold', $showtime->code) }}" class="proceed-book bg_img" data-booking-form data-background="{{ asset('frontend/assets/images/movie/movie-bg-proceed.jpg') }}">
                @csrf
                <div class="proceed-to-book">
                    <div class="book-item">
                        <span>Ghế đã chọn (tối đa {{ $maxSeats }})</span>
                        <h3 class="title" data-booking-seats>—</h3>
                    </div>
                    <div class="book-item">
                        <span>Tổng tiền</span>
                        <h3 class="title" data-booking-total>0đ</h3>
                    </div>
                    <div class="book-item">
                        <button type="submit" class="custom-button disabled" data-booking-proceed aria-disabled="true">Tiếp tục</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
