<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\TicketPrice;
use App\Services\TicketPriceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Base ticket price of each format and day type. A new showtime copies the
 * matching price, so changing it here never changes showtimes already made.
 */
class TicketPriceController extends Controller
{
    public function __construct(private TicketPriceService $ticketPrices) {}

    public function index(): View
    {
        return view('backend.ticket-prices.index', [
            'prices' => $this->ticketPrices->getTable(),
            'formats' => Movie::FORMATS,
            'dayTypes' => TicketPrice::DAY_TYPES,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];

        foreach (array_keys(Movie::FORMATS) as $format) {
            foreach (array_keys(TicketPrice::DAY_TYPES) as $dayType) {
                $rules["prices.$format.$dayType"] = ['required', 'integer', 'min:0', 'max:10000000'];
            }
        }

        $data = $request->validate($rules, [
            'prices.*.*.required' => 'Bạn chưa nhập giá.',
            'prices.*.*.integer' => 'Giá phải là số.',
            'prices.*.*.min' => 'Giá không được âm.',
            'prices.*.*.max' => 'Giá quá lớn.',
        ]);

        $this->ticketPrices->saveTable($data['prices']);

        return back()->with('status', 'Đã lưu bảng giá vé.');
    }
}
