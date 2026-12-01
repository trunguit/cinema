<header id="topbar" data-scrolled="false"
    class="fixed top-0 right-0 z-30 h-16 bg-surface border-b border-border-subtle left-0 lg:left-64 transition-all duration-300 data-[scrolled=true]:shadow-sm">
    <div class="relative flex items-center justify-between h-full gap-2 px-4 lg:px-6">
      <!-- Left Section -->
      <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">
        <!-- Unified Sidebar Toggle (mobile drawer + desktop collapse) -->
        <button type="button" id="sidebar-toggle" data-topbar-toggle class="topbar-icon-btn flex w-10 h-10 flex-shrink-0"
          aria-label="Toggle sidebar">
          <i class="ph ph-list text-xl"></i>
        </button>

        @sectionMissing('header-actions')
        <!-- Search. Below sm it hides behind the icon trigger; opening it
           sets [data-search-open] on the header and CSS does the rest
           (see "Mobile search overlay" in index.css). That rule set is
           scoped to (width < 576px), so the open state cannot survive
           into the desktop layout. max-w-md is a desktop intent, so it
           starts at sm. The input stays in the DOM at every width, so the
           "/" shortcut and topbar.js need no width-awareness. -->
        <div data-search-field
          class="topbar-search relative hidden sm:flex items-center h-10 w-full sm:max-w-md gap-2.5 pl-3 pr-2 rounded-xl bg-subtle border border-transparent transition-all duration-200 group">
          <i
            class="ph ph-magnifying-glass text-muted text-lg group-focus-within:text-primary transition-colors flex-shrink-0"></i>
          <input id="topbar-search" type="text" placeholder="Search..."
            data-placeholder-sm="Search shipments, orders, customers..." aria-label="Search"
            class="flex-1 min-w-0 h-full bg-transparent text-sm text-text placeholder:text-faint focus:outline-none truncate" />
          <!-- Revealed by topbar.js once the field has a value -->
          <button id="search-clear-btn" type="button" class="topbar-icon-btn hidden max-sm:hidden w-6 h-6 flex-shrink-0"
            aria-label="Clear search">
            <i class="ph ph-x text-sm"></i>
          </button>
          <!-- A keyboard hint needs a keyboard: sm and up only. -->
          <kbd class="kbd-hint hidden sm:inline-flex flex-shrink-0">/</kbd>
        </div>

        <!-- Mobile-only search trigger. Hidden from sm up, where the field
           itself is visible. -->
        <button type="button" id="mobile-search-btn" data-search-toggle aria-expanded="false"
          aria-controls="topbar-search" class="topbar-icon-btn inline-flex sm:hidden w-10 h-10 flex-shrink-0"
          aria-label="Search">
          <i class="ph ph-magnifying-glass text-xl"></i>
        </button>
        @endif
      </div>

      @hasSection('header-actions')
        <div class="flex shrink-0 items-center gap-2">
          @yield('header-actions')
        </div>
      @endif
    </div>
</header>
