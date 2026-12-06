<?php

namespace App\Models;

use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Movie extends Model
{
    use SoftDeletes, Translatable;

    /** Screening formats a movie or a room can have. */
    public const array FORMATS = ['2D' => '2D', '3D' => '3D'];

    /** Age ratings of the Vietnamese film classification: code => meaning. */
    public const array RATINGS = [
        'P' => 'Phim được phổ biến đến người xem ở mọi độ tuổi',
        'K' => 'Phim dành cho khán giả dưới 13 tuổi, cần có người lớn đi cùng',
        'T13' => 'Phim được phổ biến đến người xem từ đủ 13 tuổi trở lên (13+)',
        'T16' => 'Phim được phổ biến đến người xem từ đủ 16 tuổi trở lên (16+)',
        'T18' => 'Phim được phổ biến đến người xem từ đủ 18 tuổi trở lên (18+)',
        'C' => 'Phim không được phép phổ biến',
    ];

    protected $fillable = [
        'formats',
        'image',
        'director',
        'cast',
        'genres',
        'release_date',
        'duration',
        'language',
        'trailer_url',
        'rating',
        'status',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'sort_order' => 'integer',
            'duration' => 'integer',
            'release_date' => 'date',
            'formats' => 'array',
        ];
    }

    /**
     * @return list<string>
     */
    public function supportedFormats(): array
    {
        return $this->formats ?: ['2D'];
    }

    public function showtimes(): HasMany
    {
        return $this->hasMany(Showtime::class);
    }

    public function ratingLabel(): ?string
    {
        return self::RATINGS[$this->rating] ?? null;
    }

    /**
     * Embeddable player address of a YouTube trailer link (watch, youtu.be, shorts or embed form).
     */
    public function trailerEmbedUrl(): ?string
    {
        $matched = preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([\w-]{11})~', (string) $this->trailer_url, $match);

        return $matched ? 'https://www.youtube.com/embed/'.$match[1] : null;
    }

    /**
     * Released on or before today (a movie without a date counts as released).
     */
    public function scopeNowShowing(Builder $query): Builder
    {
        return $query->where(fn (Builder $query): Builder => $query
            ->whereNull('release_date')
            ->orWhereDate('release_date', '<=', today()));
    }

    /**
     * Released after today, the nearest first.
     */
    public function scopeComingSoon(Builder $query): Builder
    {
        return $query->whereDate('release_date', '>', today())->orderBy('release_date');
    }
}
