<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\FilemanagerService;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use League\Flysystem\FilesystemException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class FilemanagerController extends Controller
{
    private const array NAME_RULES = ['required', 'string', 'max:100', 'regex:/^[\pL\pN_-][\pL\pN _-]*$/u'];

    public function __construct(private FilemanagerService $media) {}

    public function index(Request $request): View|JsonResponse
    {
        $folder = $request->query('folder') ?? '';

        return $this->media->synchronized(function () use ($folder, $request): View|JsonResponse {
            $folders = $this->media->folders();
            abort_unless(is_string($folder) && $this->media->folderExists($folder), 404);

            $listing = [
                'folders' => $folders,
                'currentFolder' => $folder,
                'files' => $this->media->files($folder),
                'imageProcessingAvailable' => $this->media->canProcessImages(),
                'canManageMedia' => Gate::allows('manage-media'),
            ];

            if ($request->expectsJson()) {
                return response()->json($listing);
            }

            return view('backend.filemanager.index', $listing);
        });
    }

    public function upload(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'folder' => ['nullable', 'string'],
            'image' => [
                'required',
                File::default()->max('10mb'),
            ],
        ]);

        return $this->mutate($request, $data['folder'] ?? '', fn (string $folder) => $this->media->upload($folder, $data['image']));
    }

    public function createFolder(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'folder' => ['nullable', 'string'],
            'name' => self::NAME_RULES,
        ]);

        return $this->mutate($request, $data['folder'] ?? '', fn (string $folder) => $this->media->createFolder($folder, $data['name']));
    }

    public function renameFolder(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'folder' => ['nullable', 'string'],
            'target' => ['required', 'string', 'max:255'],
            'name' => self::NAME_RULES,
        ]);

        return $this->mutate($request, $data['folder'] ?? '', fn (string $folder) => $this->media->renameFolder($folder, $data['target'], $data['name']));
    }

    public function deleteFolder(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'folder' => ['nullable', 'string'],
            'target' => ['required', 'string', 'max:255'],
        ]);

        return $this->mutate($request, $data['folder'] ?? '', fn (string $folder) => $this->media->deleteFolder($folder, $data['target']));
    }

    public function deleteFile(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'folder' => ['nullable', 'string'],
            'target' => ['required', 'string', 'max:255'],
        ]);

        return $this->mutate($request, $data['folder'] ?? '', fn (string $folder) => $this->media->deleteFile($folder, $data['target']));
    }

    public function renameFile(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'folder' => ['nullable', 'string'],
            'target' => ['required', 'string', 'max:255'],
            'name' => self::NAME_RULES,
        ]);

        return $this->mutate($request, $data['folder'] ?? '', fn (string $folder) => $this->media->renameFile($folder, $data['target'], $data['name']));
    }

    public function cropImage(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'folder' => ['nullable', 'string'],
            'target' => ['required', 'string', 'max:255'],
            'crop' => ['required', 'array:x,y,width,height'],
            'crop.x' => ['required', 'integer', 'between:0,99'],
            'crop.y' => ['required', 'integer', 'between:0,99'],
            'crop.width' => ['required', 'integer', 'between:1,100'],
            'crop.height' => ['required', 'integer', 'between:1,100'],
        ]);
        $crop = array_map('intval', $data['crop']);

        if ($crop['x'] + $crop['width'] > 100 || $crop['y'] + $crop['height'] > 100) {
            throw ValidationException::withMessages(['crop' => 'Vùng cắt phải nằm bên trong ảnh.']);
        }

        return $this->mutate($request, $data['folder'] ?? '', fn (string $folder) => $this->media->cropImage($folder, $data['target'], $crop));
    }

    public function deleteSelection(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->has('selected')) {
            $selected = $request->validate([
                'selected' => ['required', 'array:folder,file'],
                'selected.*' => ['required', 'array', 'list', 'max:100'],
                'selected.*.*' => ['required', 'string', 'max:255'],
            ])['selected'];

            $selection = [];
            foreach ($selected as $type => $names) {
                foreach ($names as $name) {
                    $selection[] = ['name' => $name, 'type' => $type];
                }
            }
            $request->merge(['selection' => $selection]);
        }

        $data = $request->validate([
            'folder' => ['nullable', 'string'],
            'selection' => ['required', 'array', 'list', 'max:100'],
            'selection.*' => ['required', 'array:name,type'],
            'selection.*.name' => ['required', 'string', 'max:255', DIRECTORY_SEPARATOR === '\\' ? 'distinct:ignore_case' : 'distinct:strict'],
            'selection.*.type' => ['required', Rule::in(['folder', 'file'])],
        ]);

        return $this->mutate($request, $data['folder'] ?? '', fn (string $folder) => $this->media->deleteSelection($folder, $data['selection']));
    }

    private function mutate(Request $request, string $folder, Closure $operation): RedirectResponse|JsonResponse
    {
        try {
            $this->media->synchronized(function () use ($folder, $operation): void {
                abort_unless($this->media->folderExists($folder), 404);

                $operation($folder);
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['operation' => 'Filemanager đang xử lý thao tác khác. Hãy thử lại.']);
        } catch (RuntimeException|FilesystemException $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                throw $exception;
            }

            report($exception);

            throw ValidationException::withMessages(['operation' => 'Không thể lưu thay đổi vào thư viện tệp.']);
        }

        if ($request->expectsJson()) {
            return response()->json(['saved' => true]);
        }

        return to_route('filemanagerIndex', $folder === '' ? [] : ['folder' => $folder], 303)->with('status', 'Đã lưu thay đổi.');
    }
}
