<?php

namespace App\Services;

use App\Models\Language;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * Generic list/save logic for models that keep their text in a
 * `<table>_descriptions` table (see App\Models\Concerns\Translatable).
 *
 * Module services extend this class only to override a hook.
 */
class TranslatableService extends BaseService
{
    /**
     * @param  Builder<Model>  $query  Already scoped to the module (e.g. one parent).
     * @param  array{name?: string|null}  $filters
     */
    public function getList(Builder $query, bool $isTrash, array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $model = $query->getModel();
        $name = trim((string) ($filters['name'] ?? ''));

        return $query->with('descriptions')
            ->when($this->usesSoftDeletes($model) && $isTrash, fn (Builder $query): Builder => $query->onlyTrashed())
            ->when($name !== '', fn (Builder $query): Builder => $query->searchName($name))
            ->orderBy('sort_order')
            ->orderBy($model->getKeyName())
            ->paginate($perPage)
            ->appends(array_filter($filters, fn (mixed $value): bool => filled($value)));
    }

    /**
     * @param  array<string, mixed>  $data  Model attributes plus `details` (one entry per language code).
     * @param  Builder<Model>|null  $siblings  Records the new item is sorted among (default: the whole table).
     */
    public function persist(Model $record, array $data, ?Builder $siblings = null): Model
    {
        return $this->transaction(function () use ($record, $data, $siblings): Model {
            $mainCode = Language::mainCode();
            $details = $data['details'] ?? [];
            $mainDetail = $details[$mainCode] ?? null;
            $mainSlug = $mainDetail === null ? null : Str::slug(trim($mainDetail['slug'] ?? '') ?: $mainDetail['name']);

            if ($mainDetail !== null) {
                unset($details[$mainCode]);
                $details = [$mainCode => $mainDetail, ...$details];
            }

            if ($record->exists) {
                $record = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());
            }

            $attributes = array_intersect_key($data, array_flip($record->getFillable()));
            $this->saveModelWithSortOrder($record, $attributes, $siblings);

            $descriptionModel = $record->descriptions()->getRelated();

            foreach ($details as $languageCode => $detail) {
                $description = $descriptionModel->newQuery()->firstOrNew([
                    'record_id' => $record->getKey(),
                    'language_code' => $languageCode,
                ]);
                $requestedSlug = trim($detail['slug'] ?? '');
                $slugSource = $requestedSlug ?: $detail['name'];
                $keepCurrentSlug = $description->exists && filled($description->slug)
                    && (($requestedSlug !== '' && Str::slug($requestedSlug) === $description->slug)
                        || ($requestedSlug === '' && $detail['name'] === $description->name));
                $baseSlug = Str::slug($slugSource);
                $needsLanguageSuffix = $languageCode !== $mainCode
                    && ($baseSlug === $mainSlug || $descriptionModel->newQuery()
                        ->where('slug', $baseSlug)
                        ->where('language_code', '!=', $languageCode)
                        ->exists());

                $this->saveModel($description, [
                    ...$detail,
                    'record_id' => $record->getKey(),
                    'language_code' => $languageCode,
                    'slug' => $keepCurrentSlug ? $description->slug : $this->generateUniqueSlug(
                        $description,
                        $slugSource,
                        $needsLanguageSuffix ? $languageCode : null,
                    ),
                ]);
            }

            if ($record->wasRecentlyCreated === false && isset($data['details'])) {
                $record->descriptions()->whereNotIn('language_code', array_keys($details))->delete();
            }

            return $record->unsetRelation('descriptions');
        });
    }

    /**
     * Delete the record and its descriptions for good.
     */
    public function purge(Model $record): void
    {
        $this->transaction(function () use ($record): void {
            $record->descriptions()->delete();
            $this->usesSoftDeletes($record) ? $record->forceDelete() : $record->delete();
        });
    }

    protected function usesSoftDeletes(Model $model): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($model), true);
    }
}
