@extends('frontend.layouts.main')

@php
    /** @var \App\Models\Movie $item */
    $detail = $item->translation($language);
    $trailer = $item->trailerEmbedUrl();
    $facts = array_filter([
        'Đạo diễn' => $item->director,
        'Diễn viên' => $item->cast,
        'Thể loại' => $item->genres,
        'Khởi chiếu' => $item->release_date?->format('d/m/Y'),
        'Thời lượng' => $item->duration ? $item->duration.' phút' : null,
        'Định dạng' => implode(' / ', $item->supportedFormats()),
        'Ngôn ngữ' => $item->language,
    ], fn (?string $value): bool => filled($value));
@endphp

@section('title', $detail?->meta_title ?: $detail?->name)

@section('content')
<section class="movie-detail-page padding-top padding-bottom">
    <div class="container">
        @include('frontend.partials.breadcrumb', [
            'current' => $detail?->name,
            'ancestors' => [['url' => $rootUrl, 'name' => $root->translatedName($language)]],
        ])

        <h2 class="movie-detail-heading">Nội dung phim</h2>

        <div class="movie-detail-main">
            <div class="movie-detail-poster">
                <img src="{{ $item->image_url ?? asset('frontend/assets/images/movie/movie01.jpg') }}" alt="{{ $detail?->name }}">
            </div>
            <div class="movie-detail-info">
                <h1 class="movie-detail-title">{{ $detail?->name }}</h1>
                <dl class="movie-detail-facts">
                    @foreach ($facts as $label => $value)
                        <dt>{{ $label }}:</dt>
                        <dd>{{ $value }}</dd>
                    @endforeach
                    @if ($item->rating)
                        <dt>Rated:</dt>
                        <dd class="movie-detail-rated">{{ $item->rating }}{{ $item->ratingLabel() ? ' - '.$item->ratingLabel() : '' }}</dd>
                    @endif
                </dl>
                @if ($item->rating)
                    <span class="movie-detail-badge">{{ $item->rating }}</span>
                @endif
                <div>
                    <button type="button" class="custom-button movie-detail-buy" data-toggle="modal" data-target="#showtime-modal">Mua vé</button>
                </div>
            </div>
        </div>

        <div class="tab movie-detail-tabs">
            <ul class="tab-menu">
                <li class="active">Chi tiết</li>
                @if ($trailer)
                    <li>Trailer</li>
                @endif
            </ul>
            <div class="tab-area">
                <div class="tab-item active">
                    <div class="movie-detail-content">
                        @if (filled($detail?->desc_short))
                            <p>{!! nl2br(e($detail->desc_short)) !!}</p>
                        @else
                            <p>Nội dung phim đang được cập nhật.</p>
                        @endif
                    </div>
                </div>
                @if ($trailer)
                    <div class="tab-item">
                        <div class="movie-detail-trailer">
                            <iframe src="{{ $trailer }}" title="Trailer {{ $detail?->name }}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

<div class="modal fade showtime-modal" id="showtime-modal" tabindex="-1" role="dialog" aria-labelledby="showtime-modal-title" aria-hidden="true"
     data-url="{{ route('showtimes.movie', ['movie' => $item, 'lang' => $language]) }}">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <button type="button" class="showtime-modal-close" data-dismiss="modal" aria-label="Đóng">&times;</button>
            <h4 class="showtime-modal-title" id="showtime-modal-title">Lịch chiếu · {{ $detail?->name }}</h4>
            <div class="showtime-picker showtime-dates" data-showtime-dates></div>
            <div class="showtime-picker showtime-provinces" data-showtime-provinces></div>
            <div class="showtime-picker showtime-formats" data-showtime-formats></div>
            <div class="showtime-cinemas" data-showtime-cinemas>
                <p class="showtime-message">Đang tải lịch chiếu...</p>
            </div>
        </div>
    </div>
</div>
@endsection
