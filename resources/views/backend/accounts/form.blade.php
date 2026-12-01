@extends('backend.layouts.main')

@section('title', $account->exists ? 'Sửa tài khoản' : 'Thêm tài khoản')

@php
    $isSelf = $account->exists && $account->is(auth()->user());
    $access = old('access', $account->exists && ! $account->hasFullAccess() ? 'limited' : 'full');
    $selected = old('permissions', $account->permissions ?? []);
@endphp

@section('header-actions')
    <a class="inline-flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle" href="{{ route('accountsIndex') }}">
        <i class="ph ph-x" aria-hidden="true"></i> Hủy
    </a>
    <button type="submit" form="account-form" class="inline-flex items-center gap-2 rounded-lg bg-primary px-3 py-2 text-sm text-white">
        <i class="ph ph-floppy-disk" aria-hidden="true"></i> Lưu
    </button>
@endsection

@section('content')
    <div class="mx-auto w-full max-w-[1600px] p-4 sm:p-5 lg:p-6">
        <nav aria-label="Đường dẫn" class="flex items-center gap-2 text-xs text-muted">
            <a class="hover:text-heading" href="{{ route('accountsIndex') }}">Tài khoản quản trị</a>
            <i class="ph ph-caret-right" aria-hidden="true"></i>
            <span aria-current="page">@yield('title')</span>
        </nav>
        <h1 class="mb-5 mt-1.5 text-2xl font-semibold tracking-tighter text-heading">@yield('title')</h1>

        <form id="account-form" method="POST" action="{{ $account->exists ? route('accountsUpdate', $account) : route('accountsStore') }}"
            class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[minmax(0,1fr)_360px] lg:gap-5" autocomplete="off">
            @csrf
            @if ($account->exists)
                @method('PUT')
            @endif

            <section class="min-w-0 rounded-2xl border border-border bg-surface" aria-labelledby="account-content">
                <h2 id="account-content" class="border-b border-border-subtle px-4 py-3.5 font-semibold text-heading sm:px-5">Thông tin tài khoản</h2>
                <div class="grid gap-4 p-4 sm:p-5">
                    @foreach ([
                        'name' => ['Tên', 'text', 255],
                        'email' => ['Email', 'email', 255],
                        'password' => [$account->exists ? 'Mật khẩu mới (để trống nếu không đổi)' : 'Mật khẩu', 'password', 255],
                    ] as $field => [$label, $type, $length])
                        <div class="grid gap-2">
                            <label for="account-{{ $field }}">{{ $label }}</label>
                            <input class="rounded-lg border border-border bg-bg px-3 py-2" id="account-{{ $field }}"
                                name="{{ $field }}" type="{{ $type }}" maxlength="{{ $length }}"
                                @if ($field !== 'password') value="{{ old($field, $account->{$field}) }}" @endif
                                @if ($field === 'password') autocomplete="new-password" minlength="8" @endif
                                @required($field !== 'password' || ! $account->exists)
                                @error($field) aria-invalid="true" aria-describedby="account-{{ $field }}-error" @enderror>
                            @error($field)
                                <p id="account-{{ $field }}-error" class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </section>

            <div class="grid gap-4">
                <section class="rounded-2xl border border-border bg-surface" aria-labelledby="account-access">
                    <div class="border-b border-border-subtle px-4 py-3.5 sm:px-5">
                        <h2 id="account-access" class="text-base font-semibold text-heading">Quyền truy cập</h2>
                    </div>
                    <div class="grid gap-3 p-4 sm:p-5">
                        @if ($isSelf)
                            <p class="text-sm text-muted">Bạn không thể đổi quyền hoặc trạng thái của chính mình.</p>
                        @else
                            <label class="inline-flex items-center gap-2">
                                <input type="radio" name="access" value="full" class="accent-primary" data-account-access @checked($access === 'full')>
                                Toàn quyền
                            </label>
                            <label class="inline-flex items-center gap-2">
                                <input type="radio" name="access" value="limited" class="accent-primary" data-account-access @checked($access === 'limited')>
                                Chỉ các module được chọn
                            </label>
                            @error('access') <p class="text-danger">{{ $message }}</p> @enderror
                            <fieldset class="grid gap-2 rounded-lg border border-border p-3" data-account-modules>
                                <legend class="px-1 text-sm text-muted">Module được truy cập</legend>
                                @foreach (\App\Models\User::modules() as $module => $label)
                                    <label class="inline-flex items-center gap-2">
                                        <input type="checkbox" name="permissions[]" value="{{ $module }}" class="size-4 accent-primary"
                                            @checked(in_array($module, $selected, true))>
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </fieldset>
                            @error('permissions') <p class="text-danger">{{ $message }}</p> @enderror
                            @error('permissions.*') <p class="text-danger">{{ $message }}</p> @enderror
                        @endif
                    </div>
                </section>

                @unless ($isSelf)
                    <section class="rounded-2xl border border-border bg-surface" aria-labelledby="account-settings">
                        <div class="border-b border-border-subtle px-4 py-3.5 sm:px-5">
                            <h2 id="account-settings" class="text-base font-semibold text-heading">Cài đặt</h2>
                        </div>
                        <div class="grid gap-2 p-4 sm:p-5">
                            <label for="account-status">Trạng thái</label>
                            <select class="rounded-lg border border-border bg-bg px-3 py-2" id="account-status" name="status"
                                @error('status') aria-invalid="true" aria-describedby="account-status-error" @enderror>
                                <option value="1" @selected((int) old('status', $account->status ?? 1) === 1)>Hoạt động</option>
                                <option value="0" @selected((int) old('status', $account->status ?? 1) === 0)>Ngừng hoạt động</option>
                            </select>
                            @error('status')
                                <p id="account-status-error" class="text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </section>
                @endunless
            </div>
        </form>
    </div>
    <script>
        (() => {
            const modules = document.querySelector('[data-account-modules]');
            const radios = document.querySelectorAll('[data-account-access]');
            if (!modules) {
                return;
            }
            const sync = () => {
                const limited = document.querySelector('[data-account-access]:checked')?.value === 'limited';
                modules.disabled = !limited;
                modules.style.opacity = limited ? '1' : '.5';
            };
            radios.forEach((radio) => radio.addEventListener('change', sync));
            sync();
        })();
    </script>
@endsection
