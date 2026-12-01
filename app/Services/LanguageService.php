<?php

namespace App\Services;

use App\Models\Language;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LanguageService extends BaseService
{
    /** Image types that can be uploaded as a flag. SVG is not accepted because it can carry scripts. */
    public const array UPLOAD_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'gif'];

    /**
     * Flag files available in the flags folder.
     *
     * @return list<string>
     */
    public function flags(): array
    {
        $directory = public_path(config('admin.flags_path'));
        if (! is_dir($directory)) {
            return [];
        }

        $flags = [];
        foreach (new \DirectoryIterator($directory) as $file) {
            if ($file->isFile() && in_array(strtolower($file->getExtension()), ['svg', ...self::UPLOAD_EXTENSIONS], true)) {
                $flags[] = $file->getFilename();
            }
        }
        sort($flags);

        return $flags;
    }

    /**
     * Create or update a language. Exactly one language stays the main one,
     * and the main language is always enabled.
     *
     * @param  array<string, mixed>  $data
     */
    public function save(Language $language, array $data, ?UploadedFile $flag = null): Language
    {
        return $this->transaction(function () use ($language, $data, $flag): Language {
            $wantsMain = (bool) ($data['main_language'] ?? false);

            if ($language->main_language && ! $wantsMain) {
                throw ValidationException::withMessages(['main_language' => 'Phải có một ngôn ngữ chính. Hãy chọn ngôn ngữ khác làm ngôn ngữ chính.']);
            }

            $isMain = $wantsMain || (! $language->exists && ! Language::query()->where('main_language', true)->exists());

            $previousImage = $language->image;
            if ($flag !== null) {
                $data['image'] = $this->storeFlag($flag, $data['code'] ?? $language->code);
            }

            if ($isMain) {
                Language::query()->whereKeyNot($language->getKey() ?? 0)->where('main_language', true)->update(['main_language' => false]);
            }

            $data['main_language'] = $isMain;
            $data['status'] = $isMain ? true : (bool) ($data['status'] ?? true);

            if (! $language->exists) {
                $data['sort_order'] = (int) Language::query()->max('sort_order') + 1;
            }

            $this->saveModel($language, $data);
            Language::forgetRegistry();

            if ($flag !== null) {
                $this->deleteUploadedFlag($previousImage, $language->getKey());
            }

            return $language;
        });
    }

    public function delete(Language $language): void
    {
        $this->transaction(function () use ($language): void {
            $image = $language->image;
            $language->delete();
            $this->deleteUploadedFlag($image, $language->getKey());
        });
    }

    private function storeFlag(UploadedFile $flag, string $code): string
    {
        $name = 'upload-'.Str::slug($code).'-'.Str::lower(Str::random(8)).'.'.Str::lower($flag->getClientOriginalExtension() ?: $flag->guessExtension());
        $flag->move(public_path(config('admin.flags_path')), $name);

        return $name;
    }

    /**
     * Remove a flag that was uploaded from the admin once no language uses it.
     * Flags that ship with the template are never deleted.
     */
    private function deleteUploadedFlag(?string $image, mixed $exceptId): void
    {
        if ($image === null || ! str_starts_with($image, 'upload-')
            || Language::query()->where('image', $image)->exists()) {
            return;
        }

        @unlink(public_path(config('admin.flags_path')).'/'.basename($image));
    }
}
