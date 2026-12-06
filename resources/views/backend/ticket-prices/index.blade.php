@extends('backend.layouts.main')

@section('title', 'Bảng giá vé')

@section('header-actions')
    <a class="inline-flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle" href="{{ route('showtimesIndex') }}">Lịch chiếu</a>
    <button type="submit" form="ticket-price-form" class="inline-flex items-center gap-2 rounded-lg bg-primary px-3 py-2 text-sm text-white">
        <i class="ph ph-floppy-disk" aria-hidden="true"></i> Lưu
    </button>
@endsection

@section('content')
<div class="mx-auto w-full max-w-[900px] p-4 sm:p-5 lg:p-6">
    <h1 class="text-2xl font-semibold tracking-tighter text-heading">Bảng giá vé</h1>
    <p class="mb-5 mt-1 text-sm text-muted">
        Giá vé ghế thường, dùng chung cho mọi rạp. Ghế VIP cộng thêm phụ phí của loại ghế.
        Suất chiếu mới tự lấy giá ở đây; đổi giá không làm thay đổi các suất đã tạo.
    </p>

    <form id="ticket-price-form" method="POST" action="{{ route('ticketPricesUpdate') }}" class="overflow-x-auto rounded-2xl border border-border bg-surface">
        @csrf
        @method('PUT')
        <table class="w-full border-collapse text-left text-sm">
            <thead>
                <tr class="border-b border-border-subtle bg-subtle">
                    <th class="eyebrow px-4 py-2.5 text-muted" scope="col">Định dạng</th>
                    @foreach ($dayTypes as $dayLabel)
                        <th class="eyebrow px-4 py-2.5 text-muted" scope="col">{{ $dayLabel }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($formats as $format => $formatLabel)
                    <tr class="border-b border-border-subtle">
                        <th class="px-4 py-3 font-semibold text-heading" scope="row">{{ $formatLabel }}</th>
                        @foreach ($dayTypes as $dayType => $dayLabel)
                            @php($field = "prices.$format.$dayType")
                            <td class="px-4 py-3">
                                <input class="w-40 rounded-lg border border-border bg-bg px-3 py-2" type="number" min="0" step="1000" required
                                    name="prices[{{ $format }}][{{ $dayType }}]" aria-label="{{ $formatLabel }} – {{ $dayLabel }}"
                                    value="{{ old($field, $prices->get($format.'.'.$dayType)?->price) }}"> đ
                                @error($field)
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </form>
</div>
@endsection
