<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    @hasSection('description')
        <meta name="description" content="@yield('description')">
    @endif
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('frontend/favicon-ph.png') }}">
    <link rel="stylesheet" href="{{ asset('frontend/home.css') }}?v={{ filemtime(public_path('frontend/home.css')) }}">
</head>
