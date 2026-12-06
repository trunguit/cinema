@extends('backend.layouts.main')

@php
    $tabs = [
        '' => 'Tất cả',
        \App\Models\SepayTransaction::STATUS_UNMATCHED => 'Cần xem lại',
        \App\Models\SepayTransaction::STATUS_PROCESSED => 'Đã thanh toán vé',
    ];
    $current = $filters['status'] ?? '';
@endphp

@section('title', 'Giao dịch SePay')

@section('content')
    <div class="mx-auto w-full max-w-[1600px] p-4 sm:p-5 lg:p-6">
        <header class="mb-5">
            <nav aria-label="Đường dẫn">
                <ol class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
                    <li><a class="hover:text-heading" href="{{ route('dashboard') }}">Tổng quan</a></li>
                    <li aria-hidden="true"><i class="ph ph-caret-right"></i></li>
                    <li><a class="hover:text-heading" href="{{ route('bookingsIndex') }}">Đặt vé</a></li>
                    <li aria-hidden="true"><i class="ph ph-caret-right"></i></li>
                    <li class="font-medium text-heading" aria-current="page">@yield('title')</li>
                </ol>
            </nav>
            <h1 class="mt-1.5 text-2xl font-semibold leading-tight tracking-tighter text-heading sm:text-[28px]">@yield('title')</h1>
            <p class="mt-1 text-sm text-muted">Tiền vào tài khoản do SePay báo về. "Cần xem lại" là tiền không trả được vé nào (sai mã, sai số tiền, quá hạn giữ ghế, trả thừa lần hai): kiểm tra rồi hoàn tiền cho khách.</p>
        </header>

        <section class="flex flex-col rounded-2xl border border-border bg-surface" aria-labelledby="transactions-title">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border-subtle px-4 py-3.5 sm:px-5">
                <h2 id="transactions-title" class="text-base font-semibold text-heading">{{ $transactions->total() }} giao dịch</h2>
                <div class="inline-flex rounded-lg border border-border p-0.5 text-sm" role="group" aria-label="Lọc kết quả">
                    @foreach ($tabs as $value => $label)
                        <a @class(['rounded-md px-3 py-1.5', 'bg-primary text-white' => $current === $value]) @if ($current === $value) aria-current="page" @endif
                            href="{{ route('bookingsTransactions', array_filter(['status' => $value])) }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
            @include('backend.bookings.transaction-table', ['showBooking' => true])
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle px-4 py-3 sm:px-5">
                {{ $transactions->onEachSide(1)->links('backend.partials.pagination') }}
                <p class="text-sm text-muted">{{ $transactions->firstItem() ?? 0 }}–{{ $transactions->lastItem() ?? 0 }} / {{ $transactions->total() }} giao dịch</p>
            </div>
        </section>
    </div>
@endsection
