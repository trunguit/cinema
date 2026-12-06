@extends('frontend.layouts.main')

@php
    $categoryName = $category->translatedName($language);
@endphp

@section('title', $categoryName)

@section('content')
   
    <section class="movie-section movie-list-page padding-top padding-bottom">
        <div class="container">
            <div class="row flex-wrap-reverse justify-content-center">
                <div class="col-lg-12 mb-50 mb-lg-0">
                    <div class="filter-tab tab">

                        <div class="tab-area">
                            <div class="tab-item active">
                                <div class="row mb-10 justify-content-center">
                                    @forelse ($movies as $movie)
                                        @php($detail = $movie->translation($language))
                                        <div class="col-6 col-md-4 col-lg-3">
                                            <div class="movie-grid">
                                                <div class="movie-thumb c-thumb">
                                                    <a href="{{ $movie->url ?? '#0' }}">
                                                        <img src="{{ $movie->image_url ?? asset('frontend/assets/images/movie/movie01.jpg') }}" alt="{{ $detail?->name }}">
                                                    </a>
                                                </div>
                                                <div class="movie-content bg-one">
                                                    <h5 class="title m-0">
                                                        <a href="{{ $movie->url ?? '#0' }}">{{ $detail?->name }}</a>
                                                    </h5>
                                                    <p class="mt-2">{{ $movie->duration }} phút · {{ $movie->rating }} · {{ implode('/', $movie->supportedFormats()) }}</p>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="col-12">Chưa có phim.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                        {{ $movies->links('frontend.partials.pagination') }}
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
