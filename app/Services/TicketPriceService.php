<?php

namespace App\Services;

use App\Models\TicketPrice;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads and saves the shared price table (format × day type).
 */
class TicketPriceService extends BaseService
{
    /**
     * Prices keyed by `<format>.<day_type>`, e.g. `2D.weekend`.
     *
     * @return Collection<string, TicketPrice>
     */
    public function getTable(): Collection
    {
        return TicketPrice::query()->get()
            ->keyBy(fn (TicketPrice $price): string => $price->format.'.'.$price->day_type);
    }

    /**
     * @param  array<string, array<string, int|string>>  $prices  format => day type => price
     */
    public function saveTable(array $prices): void
    {
        $this->transaction(function () use ($prices): void {
            foreach ($prices as $format => $dayTypes) {
                foreach ($dayTypes as $dayType => $price) {
                    TicketPrice::query()->updateOrCreate(
                        ['format' => $format, 'day_type' => $dayType],
                        ['price' => (int) $price],
                    );
                }
            }
        });
    }
}
