<?php

namespace App\Services;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

abstract class BaseService
{
    public function reorder(Builder $query, int $movedId, int $targetId, bool $placeAfter): void
    {
        $this->transaction(function () use ($query, $movedId, $targetId, $placeAfter): void {
            $keyName = $query->getModel()->getKeyName();
            $records = $query
                ->orderBy('sort_order')
                ->orderBy($keyName)
                ->lockForUpdate()
                ->get([$keyName, 'sort_order']);
            $recordsById = $records->keyBy($keyName);

            if (! $recordsById->has($movedId) || ! $recordsById->has($targetId)) {
                throw ValidationException::withMessages(['reorder' => 'Danh sách đã thay đổi. Vui lòng tải lại trang.']);
            }

            $orderedIds = array_map(intval(...), $records->modelKeys());
            $orderedIds = array_values(array_diff($orderedIds, [$movedId]));
            $targetIndex = array_search($targetId, $orderedIds, true);
            array_splice($orderedIds, $targetIndex + (int) $placeAfter, 0, [$movedId]);

            foreach ($orderedIds as $sortOrder => $id) {
                $record = $recordsById->get($id);

                if ($record->sort_order !== $sortOrder) {
                    $this->saveModel($record, ['sort_order' => $sortOrder]);
                }
            }
        });
    }

    protected function generateUniqueSlug(Model $model, string $value, ?string $languageCode = null): string
    {
        $baseSlug = Str::slug($value) ?: 'item';
        $languageSuffix = $languageCode === null ? '' : '-'.Str::slug($languageCode);
        $counter = 0;

        do {
            $suffix = $languageSuffix.($counter === 0 ? '' : '-'.$counter);
            $slug = rtrim(substr($baseSlug, 0, 255 - strlen($suffix)), '-').$suffix;
            $counter++;
        } while ($model->newQuery()
            ->where('slug', $slug)
            ->when($model->exists, fn (Builder $query): Builder => $query->whereKeyNot($model->getKey()))
            ->exists());

        return $slug;
    }

    protected function transaction(Closure $callback): mixed
    {
        return DB::transaction($callback);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function saveModel(Model $model, array $attributes): void
    {
        $model->fill($attributes);
        $model->saveOrFail();
    }

    /**
     * Save a sortable record inside the caller's transaction.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function saveModelWithSortOrder(Model $model, array $attributes, ?Builder $scope = null): void
    {
        if (! $model->exists && (int) ($attributes['sort_order'] ?? 0) === 0) {
            ($scope ?? $model->newQuery())->toBase()->update([
                'sort_order' => DB::raw('COALESCE(sort_order, 0) + 1'),
            ]);

            $attributes['sort_order'] = 0;
        }

        $this->saveModel($model, $attributes);
    }
}
