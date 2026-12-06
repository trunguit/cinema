@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Banner> $slides */
@endphp
<!-- ==========Banner-Section========== -->
@if ($slides->isEmpty())
    <section class="banner-section">
        <div class="banner-bg bg_img bg-fixed" data-background="{{ asset('frontend/assets/images/banner/banner01.jpg') }}"></div>
        <div class="container">
            <div class="banner-content">
                <h1 class="title">{{ $section->translatedName($language) }}</h1>
            </div>
        </div>
    </section>
@else
    <div @class(['home-banner-slider', 'owl-carousel' => $slides->count() > 1])>
        @foreach ($slides as $slide)
            @php
                $detail = $slide->translation($language) ?? $slide->translation();
            @endphp
            <section class="banner-section">
                <div class="banner-bg bg-fixed"
                    style="background-image: url('{{ $slide->image_url ?? asset('frontend/assets/images/banner/banner01.jpg') }}')"></div>
                <div class="container">
                    <div class="banner-content">
                        @if (filled($detail?->desc_short))
                            <p>{{ $detail->desc_short }}</p>
                        @endif
                        @if ($slide->movie_url)
                            <a href="{{ $slide->movie_url }}" class="custom-button mt-4 d-inline-block">Đặt vé ngay</a>
                        @endif
                    </div>
                </div>
            </section>
        @endforeach
    </div>

@endif
<!-- ==========Banner-Section========== -->
