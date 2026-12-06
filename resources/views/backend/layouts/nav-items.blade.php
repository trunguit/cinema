@php
    /** `$navPrefix` keeps the group ids unique: this partial is drawn in the desktop sidebar and the mobile drawer. */
    $navPrefix ??= 'nav';
    $isActive = fn (array $module): bool => request()->routeIs(...$module['active']);
@endphp
<a class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-bg" href="{{ route('dashboard') }}"
    @if (request()->routeIs('dashboard')) aria-current="page" @endif>
    <i class="ph ph-squares-four" aria-hidden="true"></i> <span class="nav-text">Tổng quan</span>
</a>
@foreach (\App\Admin\AdminMenu::for(auth()->user()) as $entry)
    @if ($entry['type'] === 'link')
        <a class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-bg" href="{{ route($entry['module']['route']) }}"
            @if ($isActive($entry['module'])) aria-current="page" @endif>
            <i class="ph {{ $entry['module']['icon'] }}" aria-hidden="true"></i> <span class="nav-text">{{ $entry['module']['label'] }}</span>
        </a>
    @else
        @php
            $menuId = $navPrefix.'-group-'.$entry['key'];
            $isOpen = collect($entry['modules'])->contains($isActive);
        @endphp
        <div class="nav-group" data-nav-group>
            <button type="button" data-nav-trigger aria-expanded="{{ $isOpen ? 'true' : 'false' }}" aria-controls="{{ $menuId }}"
                @class(['flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left hover:bg-bg', 'font-semibold text-heading' => $isOpen])>
                <i class="ph {{ $entry['icon'] }}" aria-hidden="true"></i>
                <span class="nav-text flex-1">{{ $entry['label'] }}</span>
                <i class="ph ph-caret-down nav-text text-sm transition-transform" aria-hidden="true"></i>
            </button>
            <div id="{{ $menuId }}" data-nav-menu @class(['mt-1 flex flex-col gap-0.5', 'hidden' => ! $isOpen])>
                @foreach ($entry['modules'] as $module)
                    <a @class(['nav-sub flex items-center gap-2 rounded-lg px-3 py-1.5 hover:bg-bg', 'is-active' => $isActive($module)])
                        href="{{ route($module['route']) }}" @if ($isActive($module)) aria-current="page" @endif>
                        <i class="ph {{ $module['icon'] }}" aria-hidden="true"></i> {{ $module['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif
@endforeach
<a class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-bg" href="{{ route('filemanagerIndex') }}" data-open-filemanager
    @if (request()->routeIs('filemanager*')) aria-current="page" @endif>
    <i class="ph ph-folder-open" aria-hidden="true"></i> <span class="nav-text">Quản lý file</span>
</a>
@can('manage-accounts')
    <a class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-bg" href="{{ route('accountsIndex') }}"
        @if (request()->routeIs('accounts*')) aria-current="page" @endif>
        <i class="ph ph-users-three" aria-hidden="true"></i> <span class="nav-text">Tài khoản</span>
    </a>
@endcan
