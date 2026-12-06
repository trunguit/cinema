<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class TicketPrice extends Model
{
    public const string WEEKDAY = 'weekday';

    public const string WEEKEND = 'weekend';

    /** @var array<string, string> */
    public const array DAY_TYPES = [
        self::WEEKDAY => 'Ngày thường (T2 – T5)',
        self::WEEKEND => 'Cuối tuần (T6 – CN)',
    ];

    protected $fillable = ['format', 'day_type', 'price'];

    protected function casts(): array
    {
        return ['price' => 'integer'];
    }

    /**
     * Friday to Sunday are priced as weekend, like most Vietnamese cinemas.
     */
    public static function dayTypeOf(CarbonInterface $date): string
    {
        return in_array($date->dayOfWeekIso, [5, 6, 7], true) ? self::WEEKEND : self::WEEKDAY;
    }

    /**
     * Base price of a $format screening on $date, or null when it is not set yet.
     */
    public static function priceFor(string $format, CarbonInterface $date): ?int
    {
        return static::query()
            ->where('format', $format)
            ->where('day_type', self::dayTypeOf($date))
            ->value('price');
    }
}
