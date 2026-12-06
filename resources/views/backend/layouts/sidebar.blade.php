  <aside id="mobile-sidebar" inert
      class="fixed top-0 left-0 z-50 h-full w-[280px] bg-w1 shadow-2xl transform -translate-x-full transition-transform duration-300 lg:hidden flex flex-col">
      <!-- Mobile Header -->
      <div class="h-16 flex items-center justify-between px-4 border-b border-border">
         
          <a class='flex items-center gap-2.5 min-w-0' href="{{ route('dashboard') }}">
              <span class="h-8 w-12 flex-shrink-0">
                  <img src="{{ asset('backend/images/logo.png') }}" alt="{{ config('app.name') }}" width="48" height="32"
                      class="h-full w-full object-contain" />
              </span>
              <span class="brand-wordmark truncate">{{ config('app.name') }}</span>
          </a>
          <button id="mobile-sidebar-close"
              class="w-10 h-10 rounded-xl flex items-center justify-center text-muted hover:bg-primary/5"
              type="button" aria-label="Đóng thanh bên">
              <i class="ph ph-x text-xl"></i>
          </button>
      </div>

      <!-- Mobile Navigation -->
      <nav class="flex-1 overflow-y-auto p-4 space-y-1">
          @include('backend.layouts.nav-items', ['navPrefix' => 'mobile'])
      </nav>

      <!-- Mobile Footer — user block -->
      <div class="px-3 py-3 border-t border-border">
          <div class="flex items-center gap-3 px-2 py-1.5">
              <span class="relative w-9 h-9 rounded-full overflow-hidden flex-shrink-0 ring-1 ring-border">
                  <img src="{{ asset('backend/images/user1.png') }}" alt="" class="w-full h-full object-cover" />
              </span>
              <span class="min-w-0 flex-1">
                  <span class="block truncate text-sm font-semibold leading-snug tracking-tight text-heading">{{ auth()->user()->name }}</span>
                  <span class="block text-xs leading-snug text-muted truncate">{{ auth()->user()->email }}</span>
              </span>
          </div>
          <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button type="submit" class="mt-2 rounded-lg px-3 py-2 text-danger hover:bg-danger-soft">Đăng xuất</button>
          </form>
      </div>
  </aside>

  <!-- Desktop Sidebar -->
  <aside id="sidebar"
      class="fixed top-0 left-0 z-40 h-full w-64 bg-surface border-r border-border hidden lg:flex flex-col transition-all duration-300">
      <!-- Logo -->
      <div class="h-16 flex items-center px-4 border-b border-border-subtle">
          <!-- Brand lockup — see the note on the mobile header above. The mark
         keeps its 32x32 box in both the expanded and collapsed sidebar;
         only the wordmark is hidden by the .nav-text rule in mini mode,
         which is why the box must not depend on the available width. -->
          <a class='flex items-center gap-2 min-w-0 overflow-hidden' href="{{ route('dashboard') }}">
              <span class="h-8 w-12 flex-shrink-0">
                  <img src="{{ asset('backend/images/logo.png') }}" alt="{{ config('app.name') }}" width="48" height="32"
                      class="h-full w-full object-contain" />
              </span>
              <span class="brand-wordmark nav-text truncate">{{ config('app.name') }}</span>
          </a>
      </div>

      <!-- Navigation -->
      <nav class="flex-1 overflow-y-auto py-3 px-3 space-y-1">
          @include('backend.layouts.nav-items', ['navPrefix' => 'desktop'])
      </nav>

      <!-- Footer (mini / collapsed state) — avatar only -->
      <div class="sidebar-footer-mini px-3 py-3 flex-col items-center gap-2 border-t border-border-subtle">
          <span class="w-9 h-9 rounded-full overflow-hidden ring-1 ring-border flex-shrink-0">
              <img src="{{ asset('backend/images/user1.png') }}" alt="{{ auth()->user()->name }}" class="w-full h-full object-cover" />
          </span>
      </div>

      <!-- Footer (expanded state) — user block -->
      <div class="sidebar-footer-full relative px-3 py-3 border-t border-border-subtle">
          <button type="button" id="sidebar-user-btn" aria-controls="user-dropdown" aria-expanded="false"
              class="w-full flex items-center gap-3 px-2 py-1.5 rounded-xl hover:bg-primary-soft transition-colors text-left">
              <span class="w-9 h-9 rounded-full overflow-hidden ring-1 ring-border flex-shrink-0">
                  <img src="{{ asset('backend/images/user1.png') }}" alt="" class="w-full h-full object-cover" />
              </span>
              <span class="min-w-0 flex-1 nav-text">
                  <span class="block truncate text-sm font-semibold leading-snug tracking-tight text-heading">{{ auth()->user()->name }}</span>
                  <span class="block text-xs leading-snug text-muted truncate">{{ auth()->user()->email }}</span>
              </span>
              <i class="ph ph-caret-up-down nav-text text-sm text-faint flex-shrink-0"></i>
          </button>
          <div id="user-dropdown" hidden aria-labelledby="sidebar-user-btn"
              class="absolute left-3 right-3 z-50 rounded-xl border border-border bg-surface p-2 shadow-xl" style="bottom: 100%">
              <form method="POST" action="{{ route('logout') }}">
                  @csrf
                  <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-danger hover:bg-danger-soft">
                      <i class="ph ph-sign-out" aria-hidden="true"></i> Đăng xuất
                  </button>
              </form>
          </div>
      </div>
  </aside>
