@extends('backend.layouts.main')

@section('title', 'Tổng quan')

@section('header-actions')
    <a href="{{ route('home', absolute: false) }}" target="_blank" rel="noopener"
        class="inline-flex items-center gap-2 rounded-lg bg-primary px-3 py-2 text-sm text-white">
        <i class="ph ph-arrow-square-out" aria-hidden="true"></i> Mở trang chủ
    </a>
@endsection

@section('content')
    <div class="grid gap-6 p-4 lg:p-6">
        <div>
            <h1 class="text-2xl font-semibold">Tổng quan</h1>
            <p class="muted">Thống kê nhanh của {{ config('app.name') }}.</p>
        </div>
        @if ($cards->isNotEmpty())
            <section class="grid gap-3">
                <h2 class="font-semibold text-heading">Nội dung</h2>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($cards as $card)
                        <a class="grid gap-2 rounded-xl border border-border bg-surface p-5" href="{{ route($card['route']) }}">
                            <span class="text-muted">{{ $card['label'] }}</span>
                            <strong class="text-2xl">{{ number_format($card['total'], 0, ',', '.') }}</strong>
                            <span class="text-sm text-muted">{{ number_format($card['visible'], 0, ',', '.') }} đang hiển thị</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
        <section class="grid gap-3">
            <h2 class="font-semibold text-heading">Thư viện ảnh</h2>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <a class="grid gap-2 rounded-xl border border-border bg-surface p-5" href="{{ route('filemanagerIndex') }}">
                    <span class="text-muted">Hình ảnh</span>
                    <strong class="text-2xl">{{ number_format($totals['images'], 0, ',', '.') }}</strong>
                </a>
                <a class="grid gap-2 rounded-xl border border-border bg-surface p-5" href="{{ route('filemanagerIndex') }}">
                    <span class="text-muted">Thư mục</span>
                    <strong class="text-2xl">{{ number_format($totals['folders'], 0, ',', '.') }}</strong>
                </a>
            </div>
        </section>
    </div>
@endsection
