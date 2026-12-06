<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Ticket booking of a showtime: pick seats, then while they are held choose snacks and pay by QR.
 */
class BookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function seats(string $code): View
    {
        $showtime = $this->bookings->findOnSale($code) ?? abort(404);

        return view('frontend.booking.seats', [
            'showtime' => $showtime,
            'blocks' => $this->bookings->seatPlan($showtime),
            'movieUrl' => $this->bookings->movieUrl($showtime),
            'maxSeats' => BookingService::MAX_SEATS,
        ]);
    }

    public function hold(Request $request, string $code): RedirectResponse
    {
        $showtime = $this->bookings->findOnSale($code) ?? abort(404);

        $validated = $request->validate([
            'seat_ids' => ['required', 'array', 'min:1', 'max:'.BookingService::MAX_SEATS],
            'seat_ids.*' => ['required', 'integer', 'distinct'],
        ], [
            'seat_ids.required' => 'Bạn chưa chọn ghế.',
            'seat_ids.max' => 'Bạn chỉ được chọn tối đa '.BookingService::MAX_SEATS.' ghế.',
        ]);

        try {
            $booking = $this->bookings->hold($showtime, $validated['seat_ids']);
        } catch (ValidationException $exception) {
            return redirect()->route('booking.seats', $code)->withErrors($exception->errors());
        }

        return redirect()->route('booking.products', $booking->code);
    }

    /**
     * Step 1 while the seats are held: choose snacks.
     */
    public function products(string $code): View|RedirectResponse
    {
        $booking = $this->bookings->findOwned($code);

        if ($booking === null) {
            return $this->gone($code);
        }

        if ($booking->isPaid()) {
            return redirect()->route('booking.checkout', $code);
        }

        if (! $booking->isPending()) {
            return $this->expired($booking);
        }

        return view('frontend.booking.products', [
            'booking' => $booking,
            'showtime' => $booking->showtime,
            'seatsByType' => $this->bookings->seatsByType($booking),
            'products' => $this->bookings->products(),
            'quantities' => $booking->products->pluck('quantity', 'product_id'),
            'maxQuantity' => BookingService::MAX_PRODUCT_QUANTITY,
        ]);
    }

    public function saveProducts(Request $request, string $code): RedirectResponse
    {
        $booking = $this->bookings->findOwned($code) ?? abort(404);

        $validated = $request->validate([
            'products' => ['nullable', 'array'],
            'products.*' => ['nullable', 'integer', 'min:0', 'max:'.BookingService::MAX_PRODUCT_QUANTITY],
        ]);

        try {
            $this->bookings->saveProducts($booking, $validated['products'] ?? []);
        } catch (ValidationException $exception) {
            return redirect()->route('booking.seats', $booking->showtime->code)->withErrors($exception->errors());
        }

        return redirect()->route('booking.checkout', $code);
    }

    /**
     * Step 2 while the seats are held: contact details and QR payment. Shows the tickets once paid.
     */
    public function checkout(string $code): View|RedirectResponse
    {
        $booking = $this->bookings->findOwned($code);

        if ($booking === null) {
            return $this->gone($code);
        }

        if (! $booking->isPaid() && ! $booking->isPending()) {
            return $this->expired($booking);
        }

        if (! $booking->isPaid() && ! $booking->isAtCheckout()) {
            return redirect()->route('booking.products', $code);
        }

        return view('frontend.booking.checkout', [
            'booking' => $booking,
            'showtime' => $booking->showtime,
            'seatsByType' => $this->bookings->seatsByType($booking),
            'qr' => $booking->isPending() && $booking->hasContact() ? $this->bookings->qrPayment($booking) : null,
        ]);
    }

    /**
     * Keep the contact the tickets go to, then show the QR to pay.
     */
    public function saveContact(Request $request, string $code): RedirectResponse
    {
        $booking = $this->bookings->findOwned($code) ?? abort(404);

        if ($booking->isPaid()) {
            return redirect()->route('booking.checkout', $code);
        }

        if (! $booking->isAtCheckout()) {
            return redirect()->route('booking.products', $code);
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'regex:/^(0|\+84)[0-9]{9,10}$/'],
        ], [
            'customer_name.required' => 'Vui lòng nhập họ tên.',
            'customer_email.required' => 'Vui lòng nhập email.',
            'customer_email.email' => 'Email không hợp lệ.',
            'customer_phone.required' => 'Vui lòng nhập số điện thoại.',
            'customer_phone.regex' => 'Số điện thoại không hợp lệ.',
        ]);

        try {
            $this->bookings->saveContact($booking, $validated);
        } catch (ValidationException $exception) {
            return redirect()->route('booking.seats', $booking->showtime->code)->withErrors($exception->errors());
        }

        return redirect()->route('booking.checkout', $code);
    }

    /**
     * Polled by the payment page: paid (SePay confirmed the transfer), still waiting, or hold over.
     */
    public function status(string $code): JsonResponse
    {
        $booking = $this->bookings->findOwned($code) ?? abort(404);

        return response()->json([
            'paid' => $booking->isPaid(),
            'pending' => $booking->isPending(),
        ]);
    }

    public function cancel(string $code): RedirectResponse
    {
        $booking = $this->bookings->findOwned($code) ?? abort(404);
        $this->bookings->cancel($booking);

        return redirect()->route('booking.seats', $booking->showtime->code);
    }

    /**
     * The visitor's unpaid booking was deleted a while after it ran out: start again from the home page.
     */
    private function gone(string $code): RedirectResponse
    {
        abort_unless($this->bookings->wasMadeHere($code), 404);

        return redirect()->route('home')->withErrors(['seats' => 'Đơn đặt vé đã hết hạn và bị xóa. Vui lòng đặt lại.']);
    }

    /**
     * The hold time is over: free the seats and send the customer back to the seat plan.
     */
    private function expired(Booking $booking): RedirectResponse
    {
        $this->bookings->cancel($booking);

        return redirect()->route('booking.seats', $booking->showtime->code)
            ->withErrors(['seats' => 'Đã hết thời gian giữ ghế, ghế đã được trả lại. Vui lòng chọn lại.']);
    }
}
