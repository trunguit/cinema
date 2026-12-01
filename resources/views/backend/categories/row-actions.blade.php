@if ($record->parent_id === 0)
    <a class="topbar-icon-btn inline-flex size-10 items-center justify-center text-primary"
        href="{{ route('categoriesIndex', ['filter_parent' => $record->id]) }}" title="Danh mục con" aria-label="Danh mục con">
        <i class="ph ph-list-dashes text-lg" aria-hidden="true"></i>
    </a>
@endif
