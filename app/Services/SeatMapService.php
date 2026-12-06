<?php

namespace App\Services;

use App\Models\Room;
use App\Models\Seat;
use Illuminate\Support\Facades\DB;

class SeatMapService
{
    /**
     * Append $rows rows after the last row of the room.
     *
     * @param  list<int>  $blocks  Seats (or pairs) in each block, e.g. [4, 6, 4].
     * @param  int  $gap  Empty columns between two blocks (the aisle).
     */
    public function replace(Room $room, array $rows): void
    {
        DB::transaction(function () use ($room, $rows): void {
            $records = [];

            foreach ($rows as $label => $row) {
                foreach ($row['seats'] as $number => $isActive) {
                    $records[] = [
                        'room_id' => $room->id,
                        'row_label' => $label,
                        'number' => (int) $number,
                        'seat_type_id' => (int) $row['seat_type_id'],
                        'status' => (bool) $isActive,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            Seat::query()->upsert($records, ['room_id', 'row_label', 'number'], ['seat_type_id', 'status', 'updated_at']);

            $room->seats()->get()
                ->filter(fn (Seat $seat): bool => ! isset($rows[$seat->row_label]['seats'][$seat->number]))
                ->each(fn (Seat $seat): bool => $seat->delete());
        });
    }

    /**
     * True when a seat of $capacity placed at $col would overlap another seat of the same row.
     */
    public function overlaps(Room $room, string $rowLabel, int $col, int $capacity, ?int $ignoreSeatId = null): bool
    {
        return Seat::query()
            ->join('seat_types', 'seat_types.id', '=', 'seats.seat_type_id')
            ->where('seats.room_id', $room->id)
            ->where('seats.row_label', $rowLabel)
            ->when($ignoreSeatId, fn ($query, $id) => $query->where('seats.id', '<>', $id))
            ->where('seats.col', '<', $col + $capacity)
            ->whereRaw('seats.col + seat_types.capacity > ?', [$col])
            ->exists();
    }
}
