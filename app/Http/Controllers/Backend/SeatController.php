<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\Seat;
use App\Models\SeatType;
use App\Services\SeatMapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Seat map of one room: generate rows in bulk, then change the type of each seat.
 */
class SeatController extends Controller
{
    public function index(Room $room): View
    {
        $layout = $room->seats()->orderBy('row_label')->orderBy('number')->get()
            ->groupBy('row_label')
            ->map(fn ($seats, $label): array => [
                'label' => $label,
                'type' => $seats->first()->seat_type_id,
                'seats' => $seats->map(fn (Seat $seat): array => ['number' => $seat->number, 'active' => (bool) $seat->status])->values(),
            ])
            ->values();

        return view('backend.seats.index', [
            'room' => $room->load('cinema.descriptions'),
            'layout' => $layout,
            'seatTypes' => SeatType::query()->with('descriptions')->ordered()->get(),
        ]);
    }

    public function update(Request $request, Room $room, SeatMapService $seatMap): RedirectResponse
    {
        $data = $request->validate([
            'rows' => ['required', 'array:'.implode(',', range('A', 'Z'))],
            'rows.*.seat_type_id' => ['required', 'integer', 'exists:seat_types,id'],
            'rows.*.seats' => ['required', 'array', 'min:1', 'max:40'],
            'rows.*.seats.*' => ['required', 'boolean'],
        ], [
            'rows.required' => 'Bạn chưa tạo sơ đồ ghế. Nhập số hàng, số ghế rồi bấm "Tạo sơ đồ".',
        ]);

        $seatMap->replace($room, $data['rows']);

        return back()->with('status', 'Đã lưu sơ đồ ghế.');
    }
}
