<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('backend/images/logo.png') }}">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.1"></script>
    <script>
        (function() {
            const saved = localStorage.getItem("TaskFlow-theme");
            const prefersDark = window.matchMedia(
                "(prefers-color-scheme: dark)",
            ).matches;
            if (saved ? saved === "dark" : prefersDark) {
                document.documentElement.classList.add("dark");
            }
            if (localStorage.getItem("TaskFlow-sidebar") === "collapsed") {
                document.documentElement.classList.add("sidebar-collapsed");
            }
        })();
    </script>
    <link href="{{ asset('backend/css/index.css') }}" rel="stylesheet">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('backend/css/admin-toast.css') }}">
</head>
