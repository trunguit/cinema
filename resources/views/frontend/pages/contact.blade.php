@extends('frontend.layouts.main')

@php
    $categoryName = $category->translatedName($language);
    $detail = $category->translation($language);
@endphp

@section('title', $categoryName)

@section('content')
<section class="page-section padding-top padding-bottom">
    <div class="container">
        @include('frontend.partials.breadcrumb', ['current' => $categoryName])
        <h1 class="title mb-4">{{ $categoryName }}</h1>
        @if (filled($detail?->desc_short))
            <p>{{ $detail->desc_short }}</p>
        @endif
    </div>
</section>
@endsection
