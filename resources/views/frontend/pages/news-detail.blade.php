@extends('frontend.layouts.main')

@php
    $detail = $item->translation($language);
@endphp

@section('title', $detail?->meta_title ?: $detail?->name)

@section('content')
<section class="page-section padding-top padding-bottom">
    <div class="container">
        @include('frontend.partials.breadcrumb', [
            'current' => $detail?->name,
            'ancestors' => [['url' => $rootUrl, 'name' => $root->translatedName($language)]],
        ])
        <article class="post-item post-details">
            @if ($item->image_url)
                <div class="post-thumb mb-4">
                    <img src="{{ $item->image_url }}" alt="{{ $detail?->name }}">
                </div>
            @endif
            <div class="post-content">
                <h1 class="title">{{ $detail?->name }}</h1>
                <div class="content">
                    {!! $detail?->description !!}
                </div>
            </div>
        </article>
    </div>
</section>
@endsection
