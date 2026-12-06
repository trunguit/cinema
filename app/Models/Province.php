<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Province or centrally-run city (34 after the 2025 merger), seeded by migration.
 */
class Province extends Model
{
    /** @var array<string, string> */
    public const array TYPES = [
        'city' => 'Thành phố',
        'province' => 'Tỉnh',
    ];

    protected $fillable = ['name', 'slug', 'type', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    public function cinemas(): HasMany
    {
        return $this->hasMany(Cinema::class);
    }

    /**
     * "TP. Hồ Chí Minh", "Tỉnh Gia Lai"...
     */
    public function fullName(): string
    {
        return ($this->type === 'city' ? 'TP. ' : 'Tỉnh ').$this->name;
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
