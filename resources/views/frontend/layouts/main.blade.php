<!doctype html>
<html lang="{{ $language }}">
@include('frontend.layouts.head')
<body>
    <a class="skip" href="#noi-dung">Skip to content</a>
    @include('frontend.layouts.header')
    <main id="noi-dung">
        @yield('content')
    </main>
    @include('frontend.layouts.footer')
    <button type="button" id="back-to-top" class="back-to-top" hidden aria-label="Back to top" title="Back to top">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
    </button>
    <script defer src="{{ asset('frontend/menu.js') }}"></script>
    <script defer src="{{ asset('frontend/document-links.js') }}"></script>
    <script defer src="{{ asset('frontend/back-to-top.js') }}"></script>
</body>
</html>
