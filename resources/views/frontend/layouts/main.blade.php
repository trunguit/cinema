<!doctype html>
<html lang="{{ $language }}">
@include('frontend.layouts.head')

<body>
    <div class="preloader">
        <div class="preloader-inner">
            <div class="preloader-icon">
                <span></span>
                <span></span>
            </div>
        </div>
    </div>
    <div class="overlay"></div>
    <a href="#0" class="scrollToTop">
        <i class="fas fa-angle-up"></i>
    </a>
    @include('frontend.layouts.header')
        @yield('content')
    @include('frontend.layouts.footer')

    @include('frontend.layouts.scripts')
</body>

</html>
