@php
    /**
     * `$navigation` is an optional list of ['label' => ..., 'url' => ...] items a page can pass in.
     * Language links use the main language at `/` and the others at `/{code}`.
     */
    $navigation = collect($navigation ?? []);
    $homeUrl = $language === $mainLanguageCode ? route('home', absolute: false) : route('home.locale', $language, absolute: false);
    $languageUrl = fn (string $code): string => $code === $mainLanguageCode ? route('home', absolute: false) : route('home.locale', $code, absolute: false);
@endphp
<header class="site-header" id="dau-trang">
    <div class="shell header-inner">
        <a class="brand" href="{{ $homeUrl }}">
            <img class="brand-logo" src="{{ asset('backend/images/logo.png') }}" alt="" width="40" height="40">
            <span>{{ config('app.name') }}</span>
        </a>
        <nav class="desktop-nav" aria-label="Main navigation">
            @foreach ($navigation as $item)
                <a href="{{ $item['url'] }}" @if (! empty($item['active'])) aria-current="page" @endif>{{ $item['label'] }}</a>
            @endforeach
        </nav>
        @if ($languages->count() > 1)
            <div class="language-switch" role="group" aria-label="Language">
                @foreach ($languages as $code => $item)
                    @if ($language === $code)
                        <span class="language-active" lang="{{ $code }}" aria-current="true" aria-label="{{ $item->name }}">{{ strtoupper($code) }}</span>
                    @else
                        <a lang="{{ $code }}" href="{{ $languageUrl($code) }}" hreflang="{{ $code }}" aria-label="{{ $item->name }}">{{ strtoupper($code) }}</a>
                    @endif
                @endforeach
            </div>
        @endif
        @if ($navigation->isNotEmpty())
            <button type="button" class="mobile-menu-toggle" aria-controls="mobile-navigation" aria-expanded="false" hidden>
                <span aria-hidden="true">☰</span> Menu
            </button>
        @endif
    </div>
    @if ($navigation->isNotEmpty())
        <dialog class="mobile-navigation" id="mobile-navigation" aria-labelledby="mobile-menu-title">
            <div class="mobile-menu-heading">
                <strong id="mobile-menu-title">{{ config('app.name') }}</strong>
                <form method="dialog"><button aria-label="Close menu" autofocus>×</button></form>
            </div>
            <nav aria-label="Mobile navigation">
                @foreach ($navigation as $item)
                    <a href="{{ $item['url'] }}" @if (! empty($item['active'])) aria-current="page" @endif>{{ $item['label'] }}</a>
                @endforeach
            </nav>
        </dialog>
    @endif
</header>
