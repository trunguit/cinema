<?php

namespace App\Models;

use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One of the four fixed sections of the home page. `template` picks the
 * partial `frontend.home.<template>`; it never changes after seeding.
 */
class Home extends Model
{
    use SoftDeletes, Translatable;

    /** @var array<string, string> template => label */
    public const array TEMPLATES = [
        'banner' => 'Banner (slider)',
        'search' => 'Tìm vé nhanh',
        'movies' => 'Danh sách phim',
        'news' => 'Tin tức',
    ];

    protected $fillable = [
        'sort_order',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return Attribute<string, never>
     */
    protected function templateLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::TEMPLATES[$this->template] ?? (string) $this->template);
    }
}
