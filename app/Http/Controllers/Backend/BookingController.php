<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\SepayTransaction;
use App\Services\BookingAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Ticket bookings made on the website and the SePay transfers behind them.
 */
class BookingController extends Controller
{
    public function __construct(private BookingAdminService $bookings) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'keyword' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_map('strval', array_keys(Booking::STATUSES)))],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return view('backend.bookings.index', [
            'bookings' => $this->bookings->paginate($filters),
            'filters' => $filters,
        ]);
    }

    public function show(int $booking): View
    {
        return view('backend.bookings.show', ['booking' => $this->bookings->find($booking)]);
    }

    public function checkIn(int $booking): RedirectResponse
    {
        $record = $this->bookings->find($booking);

        if (! $this->bookings->checkIn($record)) {
            return back()->withErrors(['booking' => $record->isCheckedIn() ? 'Vé này đã được nhận trước đó.' : 'Chỉ nhận vé cho đơn đã thanh toán.']);
        }

        return back()->with('status', 'Đã xác nhận khách nhận vé '.strtoupper($record->code).'.');
    }

    public function transactions(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in([SepayTransaction::STATUS_PROCESSED, SepayTransaction::STATUS_UNMATCHED])],
        ]);

        return view('backend.bookings.transactions', [
            'transactions' => $this->bookings->transactions($filters['status'] ?? null),
            'filters' => $filters,
        ]);
    }
}
