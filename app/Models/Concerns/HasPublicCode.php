<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * A random `code` that stands for the record in customer addresses, so ids are
 * neither shown nor guessable. Filled in when the record is created.
 */
trait HasPublicCode
{
    public const int CODE_LENGTH = 10;

    protected static function bootHasPublicCode(): void
    {
        static::creating(function (self $record): void {
            $record->code ??= static::newCode();
        });
    }

    /**
     * Random lowercase letters and digits no record of this model uses yet.
     */
    public static function newCode(): string
    {
        do {
            $code = Str::lower(Str::random(self::CODE_LENGTH));
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }
}
