<?php

namespace App\Models\Concerns;

use App\Models\Language;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * For models whose text lives in a `<table>_descriptions` table
 * (one row per language, `record_id` pointing back at the model).
 *
 * The description model is `<Model>Description` in the same namespace.
 */
trait Translatable
{
    /**
     * @return class-string<Model>
     */
    public static function descriptionModel(): string
    {
        return static::class.'Description';
    }

    public function descriptions(): HasMany
    {
        return $this->hasMany(static::descriptionModel(), 'record_id');
    }

    /**
     * The description in $code (default: main language), or null.
     */
    public function translation(?string $code = null): ?Model
    {
        return $this->descriptions->firstWhere('language_code', $code ?? Language::mainCode());
    }

    /**
     * The name in $code, falling back to the main language, then any language.
     */
    public function translatedName(?string $code = null): string
    {
        $detail = $this->translation($code)
            ?? $this->translation(Language::mainCode())
            ?? $this->descriptions->first();

        return (string) ($detail?->name ?? '#'.$this->getKey());
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('status'), 1);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy($query->qualifyColumn('sort_order'))->orderBy($query->qualifyColumn($this->getKeyName()));
    }

    /**
     * Only records that have a published slug in $code (for public pages).
     */
    public function scopeLocalized(Builder $query, string $code): Builder
    {
        return $query->whereHas('descriptions', fn (Builder $details): Builder => $details
            ->where('language_code', $code)->whereNotNull('slug')->where('slug', '<>', ''));
    }

    public function scopeSearchName(Builder $query, string $name): Builder
    {
        return $query->whereHas('descriptions', fn (Builder $details): Builder => $details->whereLike('name', '%'.$name.'%'));
    }
}
