@extends('frontend.layouts.main')

{{--
    Sections come from the "Trang chủ" admin module: their order and visibility
    are set there, and each one is drawn by frontend/home/<template>.blade.php.
--}}
@section('content')
    @foreach ($sections as $section)
        @includeIf('frontend.home.'.$section->template, ['section' => $section])
    @endforeach
@endsection
