@extends('backend.layouts.main')

@section('title', 'Tài khoản quản trị')

@section('header-actions')
    <a class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-primary px-3 py-2 text-sm text-white"
        href="{{ route('accountsCreate') }}">
        <i class="ph ph-plus text-lg" aria-hidden="true"></i>
        <span>Thêm tài khoản</span>
    </a>
@endsection

@section('content')
    <div class="mx-auto w-full max-w-[1600px] p-4 sm:p-5 lg:p-6">
        <header class="mb-5">
            <nav aria-label="Đường dẫn">
                <ol class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
                    <li><a class="hover:text-heading" href="{{ route('dashboard') }}">Tổng quan</a></li>
                    <li aria-hidden="true"><i class="ph ph-caret-right"></i></li>
                    <li class="font-medium text-heading" aria-current="page">@yield('title')</li>
                </ol>
            </nav>
            <h1 class="mt-1.5 text-2xl font-semibold leading-tight tracking-tighter text-heading sm:text-[28px]">@yield('title')</h1>
        </header>

        <section class="flex flex-col rounded-2xl border border-border bg-surface" aria-labelledby="accounts-title">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border-subtle px-4 py-3.5 sm:px-5">
                <h2 id="accounts-title" class="text-base font-semibold text-heading">Tất cả tài khoản</h2>
                <form method="GET" role="search" action="{{ route('accountsIndex') }}" class="flex flex-wrap items-center gap-2">
                    <div class="relative">
                        <label for="account-search" class="sr-only">Tìm theo tên hoặc email</label>
                        <i class="ph ph-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" aria-hidden="true"></i>
                        <input class="h-10 w-full rounded-xl border border-border bg-subtle pl-9 pr-3 text-sm" id="account-search"
                            name="keyword" type="search" value="{{ $keyword }}" placeholder="Tìm tài khoản" maxlength="255">
                    </div>
                    <button type="submit" class="rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle">Tìm</button>
                </form>
            </div>
            <div class="min-w-0 overflow-x-auto">
                <table class="w-full min-w-[640px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border-subtle bg-subtle">
                            <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Tên</th>
                            <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Email</th>
                            <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Quyền truy cập</th>
                            <th scope="col" class="eyebrow px-4 py-2.5 text-center text-muted">Trạng thái</th>
                            <th scope="col" class="eyebrow px-4 py-2.5 text-muted">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($accounts as $account)
                            @php($isSelf = $account->is(auth()->user()))
                            <tr class="border-b border-border-subtle transition-colors hover:bg-subtle">
                                <th scope="row" class="px-4 py-3 font-medium text-heading">
                                    {{ $account->name }}
                                    @if ($isSelf)
                                        <span class="ml-1 text-xs font-normal text-muted">(Bạn)</span>
                                    @endif
                                </th>
                                <td class="px-4 py-3">{{ $account->email }}</td>
                                <td class="px-4 py-3">
                                    @if ($account->hasFullAccess())
                                        Toàn quyền
                                    @else
                                        {{ collect($account->permissions)->map(fn (string $module): string => \App\Models\User::modules()[$module] ?? $module)->implode(', ') ?: 'Chưa có module nào' }}
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if ($isSelf)
                                        <input type="checkbox" @checked($account->status !== false) disabled
                                            aria-label="Trạng thái của {{ $account->name }}" class="size-4 accent-primary">
                                    @else
                                        <form method="POST" action="{{ route('accountsUpdateStatus', $account) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="0">
                                            <input type="checkbox" name="status" value="1" @checked($account->status !== false)
                                                aria-label="Trạng thái của {{ $account->name }}"
                                                class="size-4 cursor-pointer accent-primary" onchange="this.form.requestSubmit()">
                                        </form>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <a href="{{ route('accountsEdit', $account) }}" aria-label="Sửa {{ $account->name }}" title="Sửa"
                                            class="topbar-icon-btn inline-flex size-10 items-center justify-center text-primary">
                                            <i class="ph ph-pencil-simple text-lg" aria-hidden="true"></i>
                                        </a>
                                        @unless ($isSelf)
                                            <form method="POST" action="{{ route('accountsDestroy', $account) }}" onsubmit="return confirm('Xóa tài khoản này?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="topbar-icon-btn inline-flex size-10 items-center justify-center text-danger" aria-label="Xóa {{ $account->name }}" title="Xóa">
                                                    <i class="ph ph-trash text-lg" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-muted">{{ $keyword !== '' ? 'Không tìm thấy tài khoản.' : 'Chưa có tài khoản.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle px-4 py-3 sm:px-5">
                {{ $accounts->onEachSide(1)->links('backend.partials.pagination') }}
                <p class="text-sm text-muted">{{ $accounts->firstItem() ?? 0 }}–{{ $accounts->lastItem() ?? 0 }} / {{ $accounts->total() }} tài khoản</p>
            </div>
        </section>
    </div>
@endsection
