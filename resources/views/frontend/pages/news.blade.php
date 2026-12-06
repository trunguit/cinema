@extends('frontend.layouts.main')

@php
    $categoryName = $category->translatedName($language);
@endphp

@section('title', $categoryName)

@section('content')
<section class="page-section padding-top padding-bottom">
    <div class="container">
        @include('frontend.partials.breadcrumb', [
            'current' => $categoryName,
            'ancestors' => $category->is($root) ? [] : [['url' => $rootUrl, 'name' => $root->translatedName($language)]],
        ])
        <h1 class="title mb-4">{{ $categoryName }}</h1>

        @if ($children->isNotEmpty())
            <ul class="page-category-tabs mb-4">
                @foreach ($children as $child)
                    @if ($child->url)
                        <li><a href="{{ $child->url }}" @class(['active' => $child->is($category)])>{{ $child->translatedName($language) }}</a></li>
                    @endif
                @endforeach
            </ul>
        @endif

        <div class="row mb-30-none">
            @forelse ($news as $item)
                @php($detail = $item->translation($language))
                <div class="col-sm-6 col-lg-4">
                    <div class="event-grid">
                        <div class="movie-thumb c-thumb">
                            <a href="{{ $item->url }}">
                                <img src="{{ $item->image_url ?? asset('frontend/assets/images/event/event01.jpg') }}" alt="{{ $detail?->name }}">
                            </a>
                        </div>
                        <div class="movie-content bg-one">
                            <h5 class="title m-0"><a href="{{ $item->url }}">{{ $detail?->name }}</a></h5>
                            @if (filled($detail?->desc_short))
                                <p class="mt-2">{{ \Illuminate\Support\Str::limit(html_entity_decode(strip_tags($detail->desc_short)), 140) }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <p class="col-12">Chưa có bài viết.</p>
            @endforelse
        </div>

        {{ $news->links() }}
    </div>
</section>
@endsection
