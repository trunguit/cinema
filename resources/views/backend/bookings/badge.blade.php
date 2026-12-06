@php
    /** @var \App\Models\Booking $booking */
    $tone = match (true) {
        $booking->isPaid() => 'bg-success-soft text-success',
        $booking->isPending() => 'bg-warning-soft text-warning',
        default => 'bg-danger-soft text-danger',
    };
@endphp
<span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium {{ $tone }}">{{ $booking->statusLabel() }}</span>
