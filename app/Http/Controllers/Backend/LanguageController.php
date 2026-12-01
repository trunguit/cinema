<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Services\LanguageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Languages the site can be written in. The main language cannot be disabled
 * or deleted; disabling another language only hides it on the public site,
 * the admin forms keep every language.
 */
class LanguageController extends Controller
{
    public function index(): View
    {
        return view('backend.languages.index', ['languages' => Language::query()->orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function create(LanguageService $service): View
    {
        return view('backend.languages.form', ['language' => new Language(['status' => true]), 'flags' => $service->flags()]);
    }

    public function store(Request $request, LanguageService $service): RedirectResponse
    {
        $service->save(new Language, $this->validated($request), $request->file('flag_upload'));

        return to_route('languagesIndex')->with('status', 'Đã thêm ngôn ngữ.');
    }

    public function edit(string $record, LanguageService $service): View
    {
        return view('backend.languages.form', ['language' => Language::query()->findOrFail($record), 'flags' => $service->flags()]);
    }

    public function update(Request $request, string $record, LanguageService $service): RedirectResponse
    {
        $language = Language::query()->findOrFail($record);
        $service->save($language, $this->validated($request, $language), $request->file('flag_upload'));

        return to_route('languagesIndex')->with('status', 'Đã cập nhật ngôn ngữ.');
    }

    public function reorder(Request $request, LanguageService $service): RedirectResponse
    {
        $data = $request->validate([
            'moved_id' => ['required', 'integer', 'min:1', 'different:target_id'],
            'target_id' => ['required', 'integer', 'min:1'],
            'place_after' => ['required', 'boolean'],
        ]);

        $service->reorder(Language::query(), (int) $data['moved_id'], (int) $data['target_id'], (bool) $data['place_after']);
        Language::forgetRegistry();

        return back();
    }

    public function updateSettings(Request $request, string $record): JsonResponse|RedirectResponse
    {
        $language = Language::query()->findOrFail($record);
        $settings = $request->validate([
            'status' => ['sometimes', 'required', 'integer', 'in:0,1'],
            'sort_order' => ['sometimes', 'required', 'integer', 'min:0', 'max:2147483647'],
        ]);

        if ($language->main_language && array_key_exists('status', $settings) && ! (bool) $settings['status']) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Không thể tắt ngôn ngữ chính.'], 422)
                : back()->withErrors(['status' => 'Không thể tắt ngôn ngữ chính.']);
        }

        $language->update($settings);

        return $request->expectsJson() ? response()->json(['saved' => true]) : back()->with('status', 'Đã cập nhật ngôn ngữ.');
    }

    public function destroy(string $record, LanguageService $service): RedirectResponse
    {
        $language = Language::query()->findOrFail($record);

        if ($language->main_language) {
            return back()->withErrors(['language' => 'Không thể xóa ngôn ngữ chính.']);
        }

        if ($language->isInUse()) {
            return back()->withErrors(['language' => 'Ngôn ngữ này đã có nội dung. Hãy tắt hiển thị thay vì xóa.']);
        }

        $service->delete($language);

        return back()->with('status', 'Đã xóa ngôn ngữ.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Language $language = null): array
    {
        $flags = app(LanguageService::class)->flags();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [$language?->exists ? 'prohibited' : 'required', 'string', 'regex:/^[a-z]{2,3}(-[a-z0-9]{2,8})?$/', 'max:10', Rule::unique(Language::class, 'code')],
            'image' => ['nullable', 'string', Rule::in($flags)],
            'flag_upload' => ['nullable', 'file', 'mimes:'.implode(',', LanguageService::UPLOAD_EXTENSIONS), 'max:512'],
            'status' => ['sometimes', 'boolean'],
            'main_language' => ['sometimes', 'boolean'],
        ], [
            'code.unique' => 'Mã ngôn ngữ đã tồn tại.',
            'code.regex' => 'Mã ngôn ngữ gồm chữ thường, ví dụ vi, en hoặc zh-cn.',
            'code.prohibited' => 'Không thể đổi mã ngôn ngữ sau khi tạo.',
        ]);

        unset($validated['flag_upload']);
        $validated['status'] = $request->boolean('status');
        $validated['main_language'] = $request->boolean('main_language');

        return $validated;
    }
}
