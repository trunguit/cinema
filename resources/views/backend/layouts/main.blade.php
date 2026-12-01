<!doctype html>
<html lang="vi" class="scroll-smooth">
@include('backend.layouts.head')

<body class="bg-bg text-text">
    <div id="mobile-sidebar-overlay"
        class="fixed inset-0 bg-black/50 z-40 hidden opacity-0 transition-opacity duration-300 lg:hidden"
       ></div>
    @include('backend.layouts.sidebar')
    @include('backend.layouts.header')
    <main id="main-content" class="flex min-h-dvh flex-col pt-16 ml-0 lg:ml-64 transition-all duration-300">
        @if ($errors->any())
            <ul class="mx-4 mt-4 rounded-lg border border-border bg-surface p-4" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        @yield('content')
        <div class="mt-auto">
            @include('backend.layouts.footer')
        </div>
    </main>
    @if (session('status'))
        <div class="admin-toast" data-admin-toast>
            <p role="status"><i class="ph ph-check-circle" aria-hidden="true"></i> {{ session('status') }}</p>
            <button type="button" aria-label="Đóng thông báo"><i class="ph ph-x" aria-hidden="true"></i></button>
        </div>
    @endif
    <script defer src="{{ asset('backend/js/admin.js') }}?v={{ filemtime(public_path('backend/js/admin.js')) }}"></script>
    @include('backend.filemanager.dialog')
</body>

</html>
