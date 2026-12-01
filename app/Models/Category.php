<?php

namespace App\Models;

use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use SoftDeletes, Translatable;

    protected $fillable = [
        'parent_id',
        'image',
        'template',
        'sort_order',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'status' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * Children of the root category that uses $template.
     */
    public static function childrenOfTemplate(string $template): \Illuminate\Database\Eloquent\Builder
    {
        return static::query()
            ->whereIn('parent_id', static::query()->where('parent_id', 0)->where('template', $template)->select('id'))
            ->ordered();
    }
}
