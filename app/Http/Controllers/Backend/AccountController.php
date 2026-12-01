<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = $request->validate(['keyword' => ['nullable', 'string', 'max:255']])['keyword'] ?? '';
        $accounts = User::query()->where('is_admin', true)
            ->when($keyword !== '', fn (Builder $query): Builder => $query->where(
                fn (Builder $search): Builder => $search->whereLike('name', '%'.$keyword.'%')
                    ->orWhereLike('email', '%'.$keyword.'%')
            ))->orderBy('name')->orderBy('id')->paginate(20)->withQueryString();

        return view('backend.accounts.index', compact('accounts', 'keyword'));
    }

    public function create(): View
    {
        return view('backend.accounts.form', ['account' => new User]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new User);
    }

    public function edit(User $account): View
    {
        abort_unless($account->is_admin, 404);

        return view('backend.accounts.form', compact('account'));
    }

    public function update(Request $request, User $account): RedirectResponse
    {
        abort_unless($account->is_admin, 404);

        return $this->save($request, $account);
    }

    public function updateStatus(Request $request, User $account): RedirectResponse
    {
        abort_unless($account->is_admin, 404);
        if ($account->is($request->user())) {
            return back()->withErrors(['account' => 'Bạn không thể khóa tài khoản đang đăng nhập.']);
        }
        $account->update($request->validate(['status' => ['required', 'boolean']]));

        return back()->with('status', 'Đã cập nhật trạng thái tài khoản.');
    }

    public function destroy(Request $request, User $account): RedirectResponse
    {
        abort_unless($account->is_admin, 404);
        if ($account->is($request->user())) {
            return back()->withErrors(['account' => 'Bạn không thể xóa tài khoản đang đăng nhập.']);
        }
        $account->delete();

        return back()->with('status', 'Đã xóa tài khoản.');
    }

    private function save(Request $request, User $account): RedirectResponse
    {
        $editing = $account->exists;
        $isSelf = $editing && $account->is($request->user());
        $limited = ! $isSelf && $request->input('access') === 'limited';
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($account->id)],
            'password' => [$editing ? 'nullable' : 'required', 'string', 'min:8', 'max:255'],
            'access' => [Rule::requiredIf(! $isSelf), Rule::in(['full', 'limited'])],
            'permissions' => [Rule::requiredIf($limited), 'nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(User::modules()))],
            'status' => ['sometimes', 'required', 'boolean'],
        ], [
            'email.unique' => 'Email đã được sử dụng.',
            'permissions.required' => 'Hãy chọn ít nhất một module.',
        ], [
            'name' => 'tên',
            'email' => 'email',
            'password' => 'mật khẩu',
            'access' => 'quyền truy cập',
            'permissions' => 'module',
            'status' => 'trạng thái',
        ]);

        $account->name = $attributes['name'];
        $account->email = $attributes['email'];
        if (filled($attributes['password'] ?? null)) {
            $account->password = $attributes['password'];
        }
        if (! $isSelf) {
            $account->permissions = $limited ? array_values(array_unique($attributes['permissions'])) : null;
            $account->status = $attributes['status'] ?? true;
        }
        $account->is_admin = true;
        $account->save();

        return to_route('accountsIndex')->with('status', $editing ? 'Đã cập nhật tài khoản.' : 'Đã thêm tài khoản.');
    }
}
