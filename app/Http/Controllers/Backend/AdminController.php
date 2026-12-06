<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Services\TranslatableService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Shared CRUD for translatable modules: list with search and trash, create,
 * edit, drag-and-drop ordering, status, soft delete, restore and permanent delete.
 *
 * A module controller only sets the properties below and overrides the hooks
 * it needs (`settingsFields`, `settingsRules`, `columns`, `blockingReason`...).
 */
abstract class AdminController extends Controller
{
    /** Fields every module can edit from the list without opening the form. */
    protected const array SETTINGS_RULES = [
        'status' => ['sometimes', 'required', 'integer', 'in:0,1'],
        'sort_order' => ['sometimes', 'required', 'integer', 'min:0', 'max:2147483647'],
    ];

    /** SEO fields stored next to the content of every language. */
    protected const array SEO_FIELDS = [
        'slug' => 'Slug',
        'meta_title' => 'Meta title',
        'meta_description' => 'Meta description',
        'meta_keyword' => 'Meta keyword',
        'meta_robots' => 'Meta robots',
    ];

    /** @var class-string<Model> */
    protected string $model;

    /** Permission key and route prefix, e.g. `news` gives `newsIndex`, `newsEdit`... */
    protected string $module;

    /** Title of the module, e.g. "Tin tức". */
    protected string $label;

    /** Name of one record in messages, e.g. "bài viết". */
    protected string $itemLabel = 'mục';

    /** @var class-string<TranslatableService> */
    protected string $service = TranslatableService::class;

    /** Blade folder of the module; falls back to the generic `backend.crud` views. */
    protected ?string $viewPath = null;

    protected function messages(): array
    {
        return [];
    }

    /** Show the SEO tab (slug and meta fields). */
    protected bool $seo = true;

    /** Blade partial with extra buttons for each row (receives `$record`). */
    protected ?string $rowActionsView = null;

    public function index(Request $request): View
    {
        $isTrash = $request->routeIs($this->routeName('Trash'));
        $filters = $request->validate($this->filterRules());
        $filters = [...$filters, 'name' => $filters['name'] ?? ''];

        $records = $this->service()->getList($this->scopeQuery($request), $isTrash, $filters);

        return view($this->view('index'), [
            ...$this->commonViewData($request),
            ...compact('records', 'filters', 'isTrash'),
            'columns' => $this->columns(),
            'title' => $this->label,
            'backUrl' => null,
            ...$this->indexData($request),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->formView($request, new $this->model, collect());
    }

    public function store(Request $request): RedirectResponse
    {
        $this->service()->persist(new $this->model, $this->validated($request) + $this->createAttributes($request), $this->siblings($request));

        return redirect()->route($this->routeName('Index'), $this->persistentQuery($request))
            ->with('status', 'Đã thêm '.$this->itemLabel.'.');
    }

    public function edit(Request $request, string $record): View
    {
        $record = $this->findRecord($record);

        return $this->formView($request, $record, $record->descriptions()->get()->keyBy('language_code'));
    }

    public function update(Request $request, string $record): RedirectResponse
    {
        $record = $this->findRecord($record);
        $this->service()->persist($record, $this->validated($request, $record), $this->siblings($request, $record));

        return redirect()->route($this->routeName('Index'), $this->persistentQuery($request, $record))
            ->with('status', 'Đã cập nhật '.$this->itemLabel.'.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'moved_id' => ['required', 'integer', 'min:1', 'different:target_id'],
            'target_id' => ['required', 'integer', 'min:1'],
            'place_after' => ['required', 'boolean'],
        ]);

        $this->service()->reorder($this->scopeQuery($request), (int) $data['moved_id'], (int) $data['target_id'], (bool) $data['place_after']);

        return back();
    }

    public function updateSettings(Request $request, string $record): JsonResponse|RedirectResponse
    {
        $this->findRecord($record)->update($request->validate(self::SETTINGS_RULES));

        return $request->expectsJson()
            ? response()->json(['saved' => true])
            : back()->with('status', 'Đã cập nhật '.$this->itemLabel.'.');
    }

    public function destroy(string $record): RedirectResponse
    {
        $this->findRecord($record)->delete();

        return back();
    }

    public function restore(string $record): RedirectResponse
    {
        $this->findRecord($record, trashed: true)->restore();

        return back();
    }

    public function forceDestroy(string $record): RedirectResponse
    {
        return DB::transaction(function () use ($record): RedirectResponse {
            $record = $this->findRecord($record, trashed: true, lock: true);

            if (($reason = $this->blockingReason($record)) !== null) {
                return back()->withErrors(['forceDestroy' => $reason]);
            }

            $this->service()->purge($record);

            return back();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Hooks: override in the module controller
    |--------------------------------------------------------------------------
    */

    /**
     * Content fields of every language. `type` is text, textarea or editor
     * (`editor-lite` for a short rich-text field).
     *
     * @return array<string, array{label: string, type: string}>
     */
    protected function detailFields(): array
    {
        return [
            'name' => ['label' => 'Tiêu đề', 'type' => 'text'],
            'desc_short' => ['label' => 'Mô tả ngắn', 'type' => 'textarea'],
            'description' => ['label' => 'Nội dung', 'type' => 'editor'],
        ];
    }

    /**
     * Inputs of the right-hand "Cài đặt" panel, besides status and sort order.
     * `type` is text, number, textarea, image or select (with `options`).
     *
     * @return list<array{name: string, label: string, type: string, options?: array<int|string, string>, blank?: string}>
     */
    protected function settingsFields(?Model $record = null): array
    {
        return [['name' => 'image', 'label' => 'Ảnh đại diện', 'type' => 'image']];
    }

    /**
     * Validation rules of the fields declared in `settingsFields()`.
     *
     * @return array<string, mixed>
     */
    protected function settingsRules(): array
    {
        return ['image' => ['nullable', 'string', 'max:255']];
    }

    /**
     * Extra columns of the list, between the name and the status.
     *
     * @return list<array{label: string, key: string, type?: string}>
     */
    protected function columns(): array
    {
        return [['label' => 'Hình ảnh', 'key' => 'image', 'type' => 'image']];
    }

    /**
     * Rules of the list filters (the `name` search is always available).
     *
     * @return array<string, mixed>
     */
    protected function filterRules(): array
    {
        return ['name' => ['nullable', 'string', 'max:255']];
    }

    /**
     * Records listed and ordered together (e.g. children of one parent).
     *
     * @return Builder<Model>
     */
    protected function scopeQuery(Request $request): Builder
    {
        return $this->model::query();
    }

    /**
     * Records a new item is ordered among. Defaults to the list scope.
     *
     * @return Builder<Model>
     */
    protected function siblings(Request $request, ?Model $record = null): Builder
    {
        return $this->scopeQuery($request);
    }

    /**
     * Attributes only set when a record is created (e.g. `parent_id`).
     *
     * @return array<string, mixed>
     */
    protected function createAttributes(Request $request): array
    {
        return [];
    }

    /**
     * Query string kept on links and redirects (e.g. `['filter_parent' => 3]`).
     *
     * @return array<string, mixed>
     */
    protected function persistentQuery(Request $request, ?Model $record = null): array
    {
        return [];
    }

    /**
     * Extra data for the list view (`title`, `backUrl`, ...).
     *
     * @return array<string, mixed>
     */
    protected function indexData(Request $request): array
    {
        return [];
    }

    /**
     * Extra data for the form view.
     *
     * @return array<string, mixed>
     */
    protected function formData(Request $request, Model $record): array
    {
        return [];
    }

    /**
     * Why the record cannot be deleted for good (still used elsewhere), or null.
     */
    protected function blockingReason(Model $record): ?string
    {
        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Internals
    |--------------------------------------------------------------------------
    */

    protected function service(): TranslatableService
    {
        return app($this->service);
    }

    protected function routeName(string $action): string
    {
        return Str::camel($this->module).$action;
    }

    /**
     * Module view when it exists, otherwise the generic one.
     */
    protected function view(string $name): string
    {
        $module = ($this->viewPath ?? 'backend.'.Str::kebab($this->module)).'.'.$name;

        return ViewFactory::exists($module) ? $module : 'backend.crud.'.$name;
    }

    /**
     * @return array<string, mixed>
     */
    protected function commonViewData(Request $request): array
    {
        return [
            'module' => $this->module,
            'routePrefix' => Str::camel($this->module),
            'moduleLabel' => $this->label,
            'itemLabel' => $this->itemLabel,
            'languages' => Language::backend(),
            'mainLanguageCode' => Language::mainCode(),
            'persistent' => $this->persistentQuery($request),
            'rowActionsView' => $this->rowActionsView,
        ];
    }

    protected function formView(Request $request, Model $record, mixed $details): View
    {
        return view($this->view('form'), [
            ...$this->commonViewData($request),
            'persistent' => $this->persistentQuery($request, $record->exists ? $record : null),
            'record' => $record,
            'details' => $details,
            'detailFields' => $this->detailFields(),
            'settingsFields' => $this->settingsFields($record),
            'seo' => $this->seo,
            'seoFields' => self::SEO_FIELDS,
            ...$this->formData($request, $record),
        ]);
    }

    protected function findRecord(string $id, bool $trashed = false, bool $lock = false): Model
    {
        $query = $this->model::query();

        if ($this->usesSoftDeletes()) {
            $query->withTrashed();
        }

        $record = $query->when($lock, fn (Builder $query): Builder => $query->lockForUpdate())->findOrFail($id);

        abort_unless($this->usesSoftDeletes() ? $record->trashed() === $trashed : ! $trashed, 404);

        return $record;
    }

    protected function usesSoftDeletes(): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($this->model), true);
    }

    /**
     * Validated attributes and `details` (blank languages dropped).
     *
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?Model $record = null): array
    {
        $validated = $request->validate($this->rules(), [
            'details.*.name.required' => 'Bạn chưa nhập tên '.$this->itemLabel.'.',
            ...$this->messages(),
        ]);

        $validated['details'] = array_filter($validated['details'], fn (array $detail): bool => filled($detail['name'] ?? null));

        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            ...self::SETTINGS_RULES,
            ...$this->settingsRules(),
            ...$this->detailRules(),
        ];
    }

    /**
     * `details.<code>.<field>` rules built from the languages and `detailFields()`.
     * Every language is validated, even the ones hidden on the public site.
     *
     * @return array<string, mixed>
     */
    protected function detailRules(): array
    {
        $codes = Language::backend()->keys()->all();
        $fields = array_keys($this->detailFields());
        if ($this->seo) {
            $fields = [...$fields, ...array_keys(self::SEO_FIELDS)];
        }

        $rules = [
            'details' => ['required', 'array:'.implode(',', $codes)],
            'details.*' => ['required', 'array:'.implode(',', $fields)],
        ];

        foreach ($fields as $field) {
            $type = $this->detailFields()[$field]['type'] ?? 'text';
            $long = in_array($field, ['description', 'meta_description', 'meta_keyword'], true) || $type !== 'text';
            $rules["details.*.$field"] = ['nullable', 'string', ...($long ? [] : ['max:255'])];
        }

        foreach ($codes as $code) {
            $rules["details.$code.name"] = [$code === Language::mainCode() ? 'required' : 'nullable', 'string', 'max:255'];
        }

        return $rules;
    }
}
