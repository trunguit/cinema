@php
    /** @var array<string, \Illuminate\Support\Collection<int, \App\Models\Movie>> $movieTabs */
    $tabLabels = ['now_showing' => 'Đang chiếu', 'coming_soon' => 'Sắp chiếu'];
    $tabs = collect($movieTabs)->filter(fn ($movies): bool => $movies->isNotEmpty());
@endphp
@if ($tabs->isNotEmpty())
    <!-- ==========Movie-Main-Section========== -->
    <section class="movie-section home-movies padding-top padding-bottom">
        <div class="container">
            <div class="tab">
                <div class="section-header-2">
                    <div class="left">
                        <h2 class="title">{{ $section->translatedName($language) }}</h2>
                    </div>
                    <ul class="tab-menu">
                        @foreach ($tabs as $key => $movies)
                            <li @class(['active' => $loop->first])>{{ $tabLabels[$key] }}</li>
                        @endforeach
                    </ul>
                </div>
                <div class="tab-area mb-30-none">
                    @foreach ($tabs as $movies)
                        <div @class(['tab-item', 'active' => $loop->first])>
                            <div class="owl-carousel owl-theme tab-slider">
                                @foreach ($movies as $movie)
                                    @php($detail = $movie->translation($language) ?? $movie->translation())
                                    <div class="item">
                                        <div class="movie-grid">
                                            <div class="movie-thumb c-thumb">
                                                <a href="{{ $movie->url ?? '#0' }}">
                                                    <img src="{{ $movie->image_url ?? asset('frontend/assets/images/movie/movie01.jpg') }}" alt="{{ $detail?->name }}">
                                                </a>
                                            </div>
                                            <div class="movie-content bg-one">
                                                <p class="home-movie-meta">{{ $movie->duration }} phút · {{ implode('/', $movie->supportedFormats()) }}</p>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
    <!-- ==========Movie-Main-Section========== -->
@endif
