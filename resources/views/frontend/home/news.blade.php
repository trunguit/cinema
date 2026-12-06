@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\News> $news */
@endphp
@if ($news->isNotEmpty())
    <!-- ==========News-Section========== -->
    <section class="padding-top padding-bottom">
        <div class="container">
            <div class="section-header-2">
                <div class="left">
                    <h2 class="title">{{ $section->translatedName($language) }}</h2>
                </div>
            </div>
            <div class="row mb-30-none justify-content-center">
                @foreach ($news as $item)
                    @php
                        $detail = $item->translation($language) ?? $item->translation();
                    @endphp
                    <div class="col-sm-6 col-lg-4">
                        <div class="event-grid">
                            <div class="movie-thumb c-thumb">
                                <a href="{{ $item->url ?? '#0' }}">
                                    <img src="{{ $item->image_url ?? asset('frontend/assets/images/event/event01.jpg') }}" alt="{{ $detail?->name }}">
                                </a>
                            </div>
                            <div class="movie-content bg-one">
                                <h5 class="title m-0"><a href="{{ $item->url ?? '#0' }}">{{ $detail?->name }}</a></h5>
                                @if (filled($detail?->desc_short))
                                    <p class="mt-2">{{ \Illuminate\Support\Str::limit(html_entity_decode(strip_tags($detail->desc_short)), 140) }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    <!-- ==========News-Section========== -->
@endif
