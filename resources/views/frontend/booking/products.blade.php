@extends('frontend.layouts.main')

@php
    /** @var \App\Models\Booking $booking */
    /** @var \App\Models\Showtime $showtime */
    $movie = $showtime->movie;
    $movieName = $movie->translatedName($language);
    $money = fn (int $amount): string => number_format($amount, 0, ',', '.').'đ';
    $endsAt = $showtime->starts_at->copy()->addMinutes((int) $movie->duration);
@endphp

@section('title', 'Bắp nước · '.$movieName)

@section('content')
<section class="checkout-page padding-top padding-bottom">
    <div class="container" data-checkout data-seconds-left="{{ $booking->secondsLeft() }}" data-seat-total="{{ $booking->seat_total }}">

        <div class="checkout-box">
            <h2 class="checkout-box-title">Đặt vé trực tuyến</h2>
            <div class="checkout-head">
                <div>
                    <p class="checkout-head-place">
                        {{ $showtime->room->cinema->translatedName($language) }} | {{ $showtime->room->translatedName($language) }} | {{ $showtime->format }}
                    </p>
                    <p class="checkout-head-time">{{ $showtime->starts_at->format('d/m/Y H:i') }} ~ {{ $endsAt->format('H:i') }}</p>
                </div>
                @include('frontend.booking.countdown')
            </div>
        </div>

        <form method="POST" action="{{ route('booking.products.save', $booking->code) }}" id="products-form">
            @csrf

            @if ($products->isNotEmpty())
                <div class="checkout-box">
                    <h3 class="checkout-section-title">Bắp nước</h3>
                    <div class="checkout-products">
                        @foreach ($products as $product)
                            @php($detail = $product->translation($language) ?? $product->translation())
                            <div class="checkout-product">
                                <div class="checkout-product-thumb">
                                    <img src="{{ $product->image_url ?? asset('frontend/assets/images/movie/movie01.jpg') }}" alt="{{ $detail?->name }}">
                                </div>
                                <div class="checkout-product-info">
                                    <h5 class="checkout-product-name">{{ $detail?->name }}</h5>
                                    @if (filled($detail?->description))
                                        <div class="checkout-product-desc">{!! $detail->description !!}</div>
                                    @endif
                                    <p class="checkout-product-price">Giá: <strong>{{ $money((int) $product->price) }}</strong></p>
                                    <div class="qty-control">
                                        <button type="button" data-quantity-step="-1" aria-label="Bớt {{ $detail?->name }}">−</button>
                                        <input type="number" name="products[{{ $product->id }}]" value="{{ old('products.'.$product->id, $quantities[$product->id] ?? 0) }}"
                                               min="0" max="{{ $maxQuantity }}" data-product-quantity data-price="{{ (int) $product->price }}"
                                               aria-label="Số lượng {{ $detail?->name }}">
                                        <button type="button" data-quantity-step="1" aria-label="Thêm {{ $detail?->name }}">+</button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="checkout-summary">
                <div class="checkout-summary-movie">
                    <img src="{{ $movie->image_url ?? asset('frontend/assets/images/movie/movie01.jpg') }}" alt="{{ $movieName }}">
                    <div>
                        <h5>{{ $movieName }}</h5>
                        <p>{{ $showtime->format }}</p>
                        <p>{{ $movie->rating }}</p>
                    </div>
                </div>
                <dl class="checkout-summary-facts">
                    <dt>Rạp</dt>
                    <dd>{{ $showtime->room->cinema->translatedName($language) }}</dd>
                    <dt>Suất chiếu</dt>
                    <dd>{{ $showtime->starts_at->format('H:i, d/m/Y') }}</dd>
                    <dt>Phòng chiếu</dt>
                    <dd>{{ $showtime->room->translatedName($language) }}</dd>
                    <dt>Ghế</dt>
                    <dd>
                        @foreach ($seatsByType as $type => $codes)
                            <span class="checkout-seat-type">{{ $type }}: {{ implode(', ', $codes) }}</span>
                        @endforeach
                    </dd>
                </dl>
                <dl class="checkout-summary-money">
                    <dt>Tiền vé</dt>
                    <dd>{{ $money($booking->seat_total) }}</dd>
                    <dt>Bắp nước</dt>
                    <dd data-product-total>{{ $money($booking->product_total) }}</dd>
                    <dt class="checkout-summary-total">Tổng</dt>
                    <dd class="checkout-summary-total" data-grand-total>{{ $money($booking->total) }}</dd>
                </dl>
            </div>

            <div class="checkout-actions">
                <button type="submit" form="checkout-cancel-form" class="custom-button checkout-cancel">Chọn lại ghế</button>
                <button type="submit" class="custom-button">Tiếp tục</button>
            </div>
        </form>

        <form method="POST" action="{{ route('booking.cancel', $booking->code) }}" id="checkout-cancel-form">
            @csrf
        </form>
    </div>
</section>
@endsection
