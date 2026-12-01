{{-- Breadcrumb: pass `$current` and optionally `$ancestors` (list of ['url' => ..., 'name' => ...]). --}}
<nav class="page-breadcrumb" aria-label="Breadcrumb">
    <ol>
        <li><a href="{{ $language === $mainLanguageCode ? route('home', absolute: false) : route('home.locale', $language, absolute: false) }}">Home</a></li>
        <li class="page-breadcrumb-separator" aria-hidden="true">›</li>
        @foreach ($ancestors ?? [] as $ancestor)
            <li><a href="{{ $ancestor['url'] }}">{{ $ancestor['name'] }}</a></li>
            <li class="page-breadcrumb-separator" aria-hidden="true">›</li>
        @endforeach
        <li class="page-breadcrumb-current" aria-current="page">{{ $current }}</li>
    </ol>
</nav>
