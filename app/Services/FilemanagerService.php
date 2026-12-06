<?php

namespace App\Services;

use GdImage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
use RuntimeException;
use Throwable;

class FilemanagerService
{
    private const string ORIGINALS = 'media/files';

    private const string THUMBNAILS = 'media/files_thumb';

    private const string WEBP = 'media/files_webp';

    private const string FOLDER_CACHE = 'folder-tree';

    private const array DOCUMENT_TYPES = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage', 'application/cdfv2'],
        'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/cdfv2'],
        'ppt' => ['application/vnd.ms-powerpoint', 'application/x-ole-storage', 'application/cdfv2'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation'],
    ];

    private const array IMAGE_TYPES = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'avif', 'svg'];

    private const array IMAGE_FORMATS = ['jpg' => 'jpeg', 'jpeg' => 'jpeg', 'png' => 'png', 'webp' => 'webp', 'gif' => 'gif', 'bmp' => 'bmp', 'avif' => 'avif'];

    private readonly FilesystemAdapter $disk;

    public function __construct()
    {
        $this->disk = Storage::disk('public');
    }

    public function synchronized(callable $operation): mixed
    {
        return Cache::store('filemanager')->lock('media-operations', 300)->block(10, $operation);
    }

    /** @return array{images: int, folders: int} */
    public function totals(): array
    {
        return $this->synchronized(function (): array {
            $images = array_filter($this->disk->allFiles(self::ORIGINALS), fn (string $path): bool => $this->isSafePath(Str::after($path, self::ORIGINALS.'/'))
                && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::IMAGE_TYPES, true)
            );

            return ['images' => count($images), 'folders' => count($this->folders())];
        });
    }

    public function canProcessImages(): bool
    {
        return function_exists('imagecreatefromstring') && function_exists('imagewebp');
    }

    /**
     * @return list<array{name: string, path: string}>
     */
    public function folders(): array
    {
        return Cache::store('filemanager')->remember(self::FOLDER_CACHE, 300, function (): array {
            $folders = [];

            foreach ($this->disk->allDirectories(self::ORIGINALS) as $directory) {
                $relative = Str::after($directory, self::ORIGINALS.'/');

                if (! $this->isSafePath($relative)) {
                    continue;
                }

                $this->ensureDirectory(self::THUMBNAILS.'/'.$relative);
                $this->ensureDirectory(self::WEBP.'/'.$relative);
                $folders[] = ['name' => basename($directory), 'path' => $relative];
            }

            return $folders;
        });
    }

    /**
     * @return list<array{name: string, path: string, previewUrl: string|null, originalUrl: string|null, canCrop: bool}>
     */
    public function files(string $folder): array
    {
        $directory = rtrim(self::ORIGINALS.'/'.$folder, '/');
        $thumbnails = array_fill_keys($this->disk->files(rtrim(self::THUMBNAILS.'/'.$folder, '/')), true);
        $webpFiles = array_fill_keys($this->disk->files(rtrim(self::WEBP.'/'.$folder, '/')), true);
        $files = [];

        foreach ($this->disk->files($directory) as $original) {
            $relative = Str::after($original, self::ORIGINALS.'/');
            $thumbnail = self::THUMBNAILS.'/'.$relative;
            $webp = $this->webpPath($relative);
            $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
            $isImage = in_array($extension, self::IMAGE_TYPES, true);
            $hasThumbnail = isset($thumbnails[$thumbnail]);

            if (isset(self::IMAGE_FORMATS[$extension]) && $this->canProcessImages() && (! $hasThumbnail || ! isset($webpFiles[$webp]))) {
                try {
                    $hasThumbnail = $this->generateVariants($relative, ! $hasThumbnail, ! isset($webpFiles[$webp])) || $hasThumbnail;
                } catch (RuntimeException|FilesystemException $exception) {
                    report($exception);
                }
            }

            $files[] = [
                'name' => basename($original),
                'path' => $relative,
                'previewUrl' => $isImage ? $this->publicUrl($hasThumbnail ? $thumbnail : $original) : null,
                'originalUrl' => ($isImage || isset(self::DOCUMENT_TYPES[$extension])) ? $this->publicUrl($original) : null,
                'canCrop' => $this->canCrop($extension),
            ];
        }

        return $files;
    }

    public function pdfUrl(string $relative): ?string
    {
        if (! $this->isSafePath($relative) || strtolower(pathinfo($relative, PATHINFO_EXTENSION)) !== 'pdf') {
            return null;
        }

        $folder = str_contains($relative, '/') ? Str::beforeLast($relative, '/') : '';
        $original = self::ORIGINALS.'/'.$relative;
        if (! $this->folderExists($folder) || is_link($this->disk->path($original)) || ! $this->disk->fileExists($original)) {
            return null;
        }

        return $this->publicUrl($original);
    }

    /**
     * Full-size URL of an image of the media library for the public site:
     * its `.webp` copy when one was generated, otherwise the original.
     * Never the thumbnail (that one is only for the admin previews). Null
     * when the path is unsafe or the file is gone.
     */
    public function imageUrl(string $relative): ?string
    {
        if (! $this->isSafePath($relative) || ! in_array(strtolower(pathinfo($relative, PATHINFO_EXTENSION)), self::IMAGE_TYPES, true)) {
            return null;
        }

        $folder = str_contains($relative, '/') ? Str::beforeLast($relative, '/') : '';
        $original = self::ORIGINALS.'/'.$relative;
        if (! $this->folderExists($folder) || is_link($this->disk->path($original)) || ! $this->disk->fileExists($original)) {
            return null;
        }

        $webp = $this->webpPath($relative);
        if (! is_link($this->disk->path($webp)) && $this->disk->fileExists($webp)) {
            return $this->publicUrl($webp);
        }

        return $this->publicUrl($original);
    }

    public function imagePreviewUrl(string $relative): ?string
    {
        if (! $this->isSafePath($relative) || ! in_array(strtolower(pathinfo($relative, PATHINFO_EXTENSION)), self::IMAGE_TYPES, true)) {
            return null;
        }

        $folder = str_contains($relative, '/') ? Str::beforeLast($relative, '/') : '';
        $original = self::ORIGINALS.'/'.$relative;
        if (! $this->folderExists($folder) || is_link($this->disk->path($original)) || ! $this->disk->fileExists($original)) {
            return null;
        }

        $thumbnail = self::THUMBNAILS.'/'.$relative;

        return $this->publicUrl($this->disk->fileExists($thumbnail) ? $thumbnail : $original);
    }

    public function folderExists(string $folder): bool
    {
        if ($folder === '') {
            return true;
        }

        if (! $this->isSafePath($folder)) {
            return false;
        }

        $directory = self::ORIGINALS;
        foreach (explode('/', $folder) as $segment) {
            $directory .= '/'.$segment;

            if (is_link($this->disk->path($directory))) {
                return false;
            }
        }

        return $this->disk->directoryExists($directory);
    }

    public function createFolder(string $folder, string $name): void
    {
        $relative = $this->newFolderPath($folder, $name);
        $this->ensureNewFolderName($relative);
        $created = [];

        try {
            foreach ([self::THUMBNAILS, self::WEBP, self::ORIGINALS] as $base) {
                $directory = $base.'/'.$relative;

                if (! $this->disk->directoryExists($directory)) {
                    $this->ensureDirectory($directory);
                    $created[] = $directory;
                }
            }
        } catch (Throwable $exception) {
            foreach (array_reverse($created) as $directory) {
                $this->disk->deleteDirectory($directory);
            }

            throw $exception;
        }

        $this->forgetFolders();
    }

    public function renameFolder(string $folder, string $target, string $name): void
    {
        $from = $this->childPath($folder, $target);
        $to = $this->newFolderPath($folder, $name);
        abort_unless($this->folderExists($from), 404);

        if ($from === $to) {
            return;
        }

        $this->ensureNewFolderName($to);
        $moved = [];

        try {
            foreach ([self::THUMBNAILS, self::WEBP, self::ORIGINALS] as $base) {
                $source = $base.'/'.$from;
                $destination = $base.'/'.$to;

                if ($this->disk->directoryExists($source)) {
                    $this->moveDirectory($source, $destination);
                    $moved[$base] = true;
                } else {
                    $this->ensureDirectory($destination);
                    $moved[$base] = false;
                }
            }
        } catch (Throwable $exception) {
            foreach (array_reverse($moved) as $base => $hadSource) {
                try {
                    if ($hadSource) {
                        $this->moveDirectory($base.'/'.$to, $base.'/'.$from);
                    } else {
                        $this->check($this->disk->deleteDirectory($base.'/'.$to));
                    }
                } catch (Throwable $rollbackError) {
                    report($rollbackError);
                }
            }

            $this->forgetFolders();

            throw $exception;
        }

        $this->forgetFolders();
    }

    public function deleteFolder(string $folder, string $name): void
    {
        $relative = $this->childPath($folder, $name);
        abort_unless($this->folderExists($relative), 404);

        try {
            foreach ([self::THUMBNAILS, self::WEBP, self::ORIGINALS] as $base) {
                $this->check($this->disk->deleteDirectory($base.'/'.$relative));
            }
        } finally {
            $this->forgetFolders();
        }
    }

    public function deleteFile(string $folder, string $name): void
    {
        $relative = $this->existingFile($folder, $name);

        $this->check($this->disk->delete([self::THUMBNAILS.'/'.$relative, $this->webpPath($relative)]));
        $this->check($this->disk->delete(self::ORIGINALS.'/'.$relative));
    }

    /**
     * @param  list<array{name: string, type: 'folder'|'file'}>  $selection
     */
    public function deleteSelection(string $folder, array $selection): void
    {
        foreach ($selection as $item) {
            if ($item['type'] === 'folder') {
                abort_unless($this->folderExists($this->childPath($folder, $item['name'])), 404);
            } else {
                $this->existingFile($folder, $item['name']);
            }
        }

        foreach ($selection as $item) {
            if ($item['type'] === 'folder') {
                $this->deleteFolder($folder, $item['name']);
            } else {
                $this->deleteFile($folder, $item['name']);
            }
        }
    }

    public function renameFile(string $folder, string $target, string $name): void
    {
        $source = $this->existingFile($folder, $target);
        $extension = pathinfo($target, PATHINFO_EXTENSION);
        $newName = $extension === '' ? $name : $name.'.'.$extension;
        if (str_contains($name, '/') || ! $this->isSafePath($name) || ! $this->isSafePath($newName)) {
            throw ValidationException::withMessages(['name' => 'Tên tệp không hợp lệ.']);
        }

        $destination = $this->childPath($folder, $newName);
        if ($source === $destination) {
            return;
        }

        if ($this->uploadNameExists($destination)) {
            throw ValidationException::withMessages(['name' => 'Tên tệp này đã tồn tại.']);
        }

        $moved = [];
        try {
            foreach ([
                self::THUMBNAILS.'/'.$source => self::THUMBNAILS.'/'.$destination,
                $this->webpPath($source) => $this->webpPath($destination),
                self::ORIGINALS.'/'.$source => self::ORIGINALS.'/'.$destination,
            ] as $from => $to) {
                if ($this->disk->fileExists($from)) {
                    $this->check($this->disk->move($from, $to));
                    $moved[$from] = $to;
                }
            }
        } catch (Throwable $exception) {
            foreach (array_reverse($moved, true) as $from => $to) {
                $this->check($this->disk->move($to, $from));
            }

            throw $exception;
        }
    }

    /**
     * @param  array{x: int, y: int, width: int, height: int}  $crop
     */
    public function cropImage(string $folder, string $name, array $crop): void
    {
        $source = $this->existingFile($folder, $name);
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $image = $this->canCrop($extension) ? $this->readImage($source) : null;
        if ($image === null) {
            throw ValidationException::withMessages(['crop' => 'Không thể cắt ảnh này.']);
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $left = intdiv($crop['x'] * $width, 100);
        $top = intdiv($crop['y'] * $height, 100);
        $cropped = imagecrop($image, [
            'x' => $left,
            'y' => $top,
            'width' => max(1, intdiv(($crop['x'] + $crop['width']) * $width, 100) - $left),
            'height' => max(1, intdiv(($crop['y'] + $crop['height']) * $height, 100) - $top),
        ]);
        $this->check($cropped instanceof GdImage);
        imagesavealpha($cropped, true);

        $stem = Str::limit(pathinfo($name, PATHINFO_FILENAME), 100, '').'-crop';
        $destination = $this->availableImagePath($folder, $stem, $extension);
        $this->writeImage(self::ORIGINALS.'/'.$destination, $cropped, 'image'.self::IMAGE_FORMATS[$extension]);
        $this->completeImage($destination, 'crop');
    }

    public function upload(string $folder, UploadedFile $image): void
    {
        $mime = strtolower((string) $image->getMimeType());
        $documentExtension = strtolower($image->getClientOriginalExtension());
        $isDocument = in_array($mime, self::DOCUMENT_TYPES[$documentExtension] ?? [], true);
        $extension = $isDocument ? $documentExtension : match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
            default => throw ValidationException::withMessages(['image' => 'Chọn ảnh hoặc tài liệu Word, Excel, PDF, PowerPoint hợp lệ.']),
        };
        if (! $isDocument && $extension !== 'svg' && ! $this->canProcessImages()) {
            throw ValidationException::withMessages(['image' => 'PHP cần GD có hỗ trợ WebP để tải ảnh raster.']);
        }

        $stem = substr(Str::slug(pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME)), 0, 100) ?: 'image';
        if (! $this->isSafePath($stem)) {
            $stem = 'image-'.$stem;
        }

        $relative = $this->availableImagePath($folder, $stem, $extension);
        $original = self::ORIGINALS.'/'.$relative;
        if ($extension === 'svg') {
            $this->check($this->disk->put($original, $this->staticSvg($image)));

            return;
        }

        $this->check($this->disk->putFileAs(dirname($original), $image, basename($original)) !== false);
        if (! $isDocument) {
            $this->completeImage($relative, 'image');
        }
    }

    private function staticSvg(UploadedFile $image): string
    {
        $invalid = fn () => ValidationException::withMessages([
            'image' => 'SVG chỉ hỗ trợ hình tĩnh, không có script, CSS nhúng hoặc tài nguyên bên ngoài.',
        ]);
        $document = new \DOMDocument;
        $options = LIBXML_NONET;
        if (defined('LIBXML_NO_XXE')) {
            $options |= constant('LIBXML_NO_XXE');
        }

        if (! @$document->loadXML($image->get(), $options)
            || $document->doctype || $document->documentElement?->localName !== 'svg'
            || $document->documentElement->namespaceURI !== 'http://www.w3.org/2000/svg') {
            throw $invalid();
        }

        $elements = explode(' ', 'svg g path circle ellipse rect line polyline polygon defs linearGradient radialGradient stop clipPath mask symbol use title desc text tspan');
        $attributes = explode(' ', 'id version viewBox width height x y x1 x2 y1 y2 dx dy cx cy r rx ry fx fy fr d points transform preserveAspectRatio fill fill-rule fill-opacity stroke stroke-width stroke-linecap stroke-linejoin stroke-dasharray stroke-dashoffset stroke-miterlimit stroke-opacity opacity clip-path clip-rule mask vector-effect gradientUnits gradientTransform spreadMethod offset stop-color stop-opacity clipPathUnits maskUnits maskContentUnits text-anchor dominant-baseline font-size font-family font-weight href');
        foreach ($document->getElementsByTagName('*') as $node) {
            if ($node->namespaceURI !== 'http://www.w3.org/2000/svg' || ! in_array($node->localName, $elements, true)) {
                throw $invalid();
            }
            foreach ($node->attributes as $attribute) {
                $name = $attribute->localName;
                $value = trim($attribute->value);
                if ($name === 'space' && $attribute->namespaceURI === 'http://www.w3.org/XML/1998/namespace'
                    && in_array($value, ['default', 'preserve'], true)) {
                    continue;
                }

                if (! in_array($name, $attributes, true)
                    || ($attribute->namespaceURI !== null && ! ($name === 'href' && $attribute->namespaceURI === 'http://www.w3.org/1999/xlink'))
                    || ($name === 'href' && ! preg_match('/^#[\w.-]+$/D', $value))
                    || str_contains($value, '\\')
                    || (preg_match('/url\s*\(/i', $value) && ! preg_match('/^url\(\s*#[\w.-]+\s*\)$/iD', $value))) {
                    throw $invalid();
                }
            }
        }

        $xpath = new \DOMXPath($document);
        foreach ($xpath->query('//processing-instruction()') as $instruction) {
            $instruction->parentNode->removeChild($instruction);
        }

        return $document->saveXML($document->documentElement);
    }

    private function completeImage(string $relative, string $field): void
    {
        try {
            if (! $this->generateVariants($relative, true, true)) {
                throw ValidationException::withMessages([$field => 'Không thể đọc ảnh hoặc ảnh vượt giới hạn kích thước.']);
            }
        } catch (Throwable $exception) {
            $this->disk->delete([self::ORIGINALS.'/'.$relative, self::THUMBNAILS.'/'.$relative, $this->webpPath($relative)]);

            throw $exception;
        }
    }

    private function generateVariants(string $relative, bool $needsThumbnail, bool $needsWebp): bool
    {
        $image = $this->readImage($relative);
        if ($image === null) {
            return false;
        }

        if ($needsThumbnail) {
            $size = 240;
            $width = imagesx($image);
            $height = imagesy($image);
            $side = min($width, $height);
            $thumbnail = imagecreatetruecolor($size, $size);
            $this->check($thumbnail instanceof GdImage);
            imagealphablending($thumbnail, false);
            imagesavealpha($thumbnail, true);
            $this->check(imagecopyresampled($thumbnail, $image, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), $size, $size, $side, $side));
            $encoder = 'image'.self::IMAGE_FORMATS[strtolower(pathinfo($relative, PATHINFO_EXTENSION))];
            $this->writeImage(self::THUMBNAILS.'/'.$relative, $thumbnail, $encoder);
        }

        if ($needsWebp) {
            $this->writeImage($this->webpPath($relative), $image, 'imagewebp');
        }

        return true;
    }

    private function readImage(string $relative): ?GdImage
    {
        $format = self::IMAGE_FORMATS[strtolower(pathinfo($relative, PATHINFO_EXTENSION))] ?? null;
        $decoder = 'imagecreatefrom'.$format;
        $original = $this->disk->path(self::ORIGINALS.'/'.$relative);
        $info = @getimagesize($original);

        if (! $info || $info[0] > 4000 || $info[1] > 4000 || ! function_exists($decoder) || ! function_exists('image'.$format)) {
            return null;
        }

        $image = @$decoder($original);
        if ($image === false) {
            return null;
        }

        if (! imageistruecolor($image)) {
            $this->check(imagepalettetotruecolor($image));
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    private function canCrop(string $extension): bool
    {
        return $this->canProcessImages() && isset(self::IMAGE_FORMATS[$extension]) && $extension !== 'gif';
    }

    private function existingFile(string $folder, string $name): string
    {
        $relative = $this->childPath($folder, $name);
        $original = self::ORIGINALS.'/'.$relative;
        abort_unless($this->disk->fileExists($original) && ! is_link($this->disk->path($original)), 404);

        return $relative;
    }

    private function availableImagePath(string $folder, string $stem, string $extension): string
    {
        $relative = $this->childPath($folder, $stem.'.'.$extension);

        for ($counter = 1; $this->uploadNameExists($relative); $counter++) {
            $relative = $this->childPath($folder, $stem.'-'.$counter.'.'.$extension);
        }

        return $relative;
    }

    private function writeImage(string $destination, GdImage $image, callable $encode): void
    {
        $this->ensureDirectory(dirname($destination));
        $temporary = tempnam($this->disk->path(dirname($destination)), 'media-');

        if ($temporary === false) {
            throw new RuntimeException('Could not create temporary image.');
        }

        try {
            $this->check($encode($image, $temporary) && @getimagesize($temporary) !== false);
            $this->check(File::move($temporary, $this->disk->path($destination)));
        } finally {
            if (is_file($temporary)) {
                File::delete($temporary);
            }
        }
    }

    private function webpPath(string $relative): string
    {
        return self::WEBP.'/'.$relative.'.webp';
    }

    private function uploadNameExists(string $relative): bool
    {
        return $this->disk->exists(self::ORIGINALS.'/'.$relative)
            || $this->disk->exists(self::THUMBNAILS.'/'.$relative)
            || $this->disk->exists($this->webpPath($relative));
    }

    private function ensureNewFolderName(string $relative): void
    {
        if ($this->disk->exists(self::ORIGINALS.'/'.$relative)
            || $this->disk->exists(self::THUMBNAILS.'/'.$relative)
            || $this->disk->exists(self::WEBP.'/'.$relative)) {
            throw ValidationException::withMessages(['name' => 'Tên thư mục này đã tồn tại.']);
        }
    }

    private function ensureDirectory(string $directory): void
    {
        if (! $this->disk->directoryExists($directory)) {
            $this->check($this->disk->makeDirectory($directory));
        }
    }

    private function childPath(string $folder, string $name): string
    {
        abort_unless(! str_contains($name, '/') && $this->isSafePath($name), 404);

        return ltrim($folder.'/'.$name, '/');
    }

    private function newFolderPath(string $folder, string $name): string
    {
        if (! $this->isSafePath($name)) {
            throw ValidationException::withMessages(['name' => 'Tên thư mục này không hợp lệ.']);
        }

        return $this->childPath($folder, $name);
    }

    private function isSafePath(string $path): bool
    {
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || str_starts_with($segment, '.') || rtrim($segment, ' .') !== $segment
                || preg_match('~[\\x00-\\x1f\\x7f<>:"\\\\|?*]~', $segment)
                || preg_match('/^(con|prn|aux|nul|com[1-9¹²³]|lpt[1-9¹²³])(?:\\.|$)/iu', $segment)) {
                return false;
            }
        }

        return true;
    }

    private function publicUrl(string $path): string
    {
        return $this->disk->url(implode('/', array_map('rawurlencode', explode('/', $path))));
    }

    private function moveDirectory(string $source, string $destination): void
    {
        $from = str_replace('/', DIRECTORY_SEPARATOR, $this->disk->path($source));
        $to = str_replace('/', DIRECTORY_SEPARATOR, $this->disk->path($destination));

        if (File::moveDirectory($from, $to)) {
            return;
        }

        if (DIRECTORY_SEPARATOR !== '\\') {
            throw new RuntimeException(error_get_last()['message'] ?? 'Could not move the media directory.');
        }

        $directories = $this->disk->allDirectories($source);
        $files = $this->disk->allFiles($source);
        $moved = [];

        try {
            $this->ensureDirectory($destination);
            foreach ($directories as $directory) {
                $this->ensureDirectory($destination.Str::after($directory, $source));
            }

            foreach ($files as $file) {
                $newFile = $destination.Str::after($file, $source);
                $this->check($this->disk->move($file, $newFile));
                $moved[$file] = $newFile;
            }

            $this->check($this->disk->deleteDirectory($source));
        } catch (Throwable $exception) {
            $this->ensureDirectory($source);
            foreach ($directories as $directory) {
                $this->ensureDirectory($directory);
            }

            foreach ($moved as $oldFile => $newFile) {
                $this->check($this->disk->move($newFile, $oldFile));
            }

            $this->disk->deleteDirectory($destination);

            throw $exception;
        }
    }

    private function forgetFolders(): void
    {
        Cache::store('filemanager')->forget(self::FOLDER_CACHE);
    }

    private function check(bool $successful): void
    {
        if (! $successful) {
            throw new RuntimeException('Could not complete the media filesystem operation.');
        }
    }
}
