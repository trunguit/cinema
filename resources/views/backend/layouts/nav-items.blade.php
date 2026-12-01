<a class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-bg" href="{{ route('dashboard') }}"
    @if (request()->routeIs('dashboard')) aria-current="page" @endif>
    <i class="ph ph-squares-four" aria-hidden="true"></i> <span class="nav-text">Tổng quan</span>
</a>
@foreach (config('admin.modules') as $key => $module)
    @can('module', $key)
        <a class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-bg" href="{{ route($module['route']) }}"
            @if (request()->routeIs(...$module['active'])) aria-current="page" @endif>
            <i class="ph {{ $module['icon'] }}" aria-hidden="true"></i> <span class="nav-text">{{ $module['label'] }}</span>
        </a>
    @endcan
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
