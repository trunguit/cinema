@php
    $money = fn (int $amount): string => number_format($amount, 0, ',', '.').' đ';
    $columns = $showBooking ? 7 : 6;
@endphp
<div class="min-w-0 overflow-x-auto">
    <table class="w-full min-w-[900px] border-collapse text-left text-sm">
        <thead>
            <tr class="border-b border-border-subtle bg-subtle">
                <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Mã GD SePay</th>
                <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Thời gian</th>
                <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Số tiền</th>
                <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Mã thanh toán</th>
                <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Tham chiếu</th>
                @if ($showBooking)
                    <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Vé</th>
                @endif
                <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Kết quả</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $transaction)
                <tr class="border-b border-border-subtle transition-colors hover:bg-subtle">
                    <th scope="row" class="px-4 py-3 font-medium text-heading">{{ $transaction->sepay_id }}</th>
                    <td class="px-4 py-3">{{ $transaction->transaction_date?->format('H:i:s d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-3">
                        {{ $transaction->transfer_type === 'out' ? '−' : '+' }}{{ $money($transaction->transfer_amount) }}
                    </td>
                    <td class="px-4 py-3">{{ $transaction->code ?? '—' }}</td>
                    <td class="px-4 py-3 text-muted">{{ $transaction->reference_code ?? '—' }}</td>
                    @if ($showBooking)
                        <td class="px-4 py-3">
                            @if ($transaction->booking)
                                <a class="text-primary hover:underline" href="{{ route('bookingsShow', $transaction->booking_id) }}">{{ strtoupper($transaction->booking->code) }}</a>
                            @else
                                <span class="text-muted">Không khớp vé</span>
                            @endif
                        </td>
                    @endif
                    <td class="px-4 py-3">
                        @if ($transaction->success)
                            <span class="inline-flex rounded-full bg-success-soft px-2.5 py-1 text-xs font-medium text-success">Đã thanh toán vé</span>
                        @else
                            <span class="inline-flex rounded-full bg-danger-soft px-2.5 py-1 text-xs font-medium text-danger">Cần xem lại / hoàn tiền</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $columns }}" class="px-4 py-8 text-center text-muted">Chưa có giao dịch nào.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
