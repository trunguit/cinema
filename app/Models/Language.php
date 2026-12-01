<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Languages the content can be written in.
 *
 * `backend()` returns every language (used by the admin forms and validation),
 * `frontend()` only the enabled ones (used by the public site). The main
 * language can never be disabled.
 */
class Language extends Model
{
    private const string REGISTRY = 'languages.registry';

    protected $fillable = [
        'name',
        'image',
        'code',
        'status',
        'main_language',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
            'main_language' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::forgetRegistry());
        static::deleted(fn () => static::forgetRegistry());
    }

    /**
     * Every language, keyed by code. Used by admin forms and validation.
     *
     * @return Collection<string, Language>
     */
    public static function backend(): Collection
    {
        if (! app()->bound(self::REGISTRY)) {
            app()->instance(self::REGISTRY, static::loadAll());
        }

        return app(self::REGISTRY);
    }

    /**
     * Enabled languages, keyed by code. Used by the public site.
     *
     * @return Collection<string, Language>
     */
    public static function frontend(): Collection
    {
        return static::backend()->filter(fn (Language $language): bool => $language->status || $language->main_language);
    }

    public static function mainCode(): string
    {
        $languages = static::backend();

        return (string) ($languages->search(fn (Language $language): bool => $language->main_language)
            ?: $languages->keys()->first());
    }

    public static function forgetRegistry(): void
    {
        app()->forgetInstance(self::REGISTRY);
    }

    /**
     * URL of the flag image, or null when the language has none.
     */
    public function flagUrl(): ?string
    {
        return filled($this->image) ? asset(config('admin.flags_path').'/'.$this->image) : null;
    }

    /**
     * Whether any translatable module already stores content in this language.
     */
    public function isInUse(): bool
    {
        return collect(config('admin.modules'))
            ->pluck('model')->filter()
            ->filter(fn (string $model): bool => in_array(Concerns\Translatable::class, class_uses_recursive($model), true))
            ->contains(fn (string $model): bool => $model::descriptionModel()::query()->where('language_code', $this->code)->exists());
    }

    /**
     * @return Collection<string, Language>
     */
    private static function loadAll(): Collection
    {
        if (Schema::hasTable('languages')) {
            $languages = static::query()->orderBy('sort_order')->orderBy('id')->get()->keyBy('code');

            if ($languages->isNotEmpty()) {
                return $languages;
            }
        }

        $fallback = config('admin.fallback_language');

        return collect([$fallback['code'] => new static([...$fallback, 'status' => true, 'main_language' => true, 'sort_order' => 0])]);
    }
}
