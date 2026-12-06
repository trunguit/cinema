@extends('backend.crud.index')

@section('list-filters')
    <label for="banners-page" class="sr-only">Trang</label>
    <select class="h-10 rounded-xl border border-border bg-subtle px-3 text-sm" id="banners-page" name="category_id" onchange="this.form.requestSubmit()">
        <option value="">Tất cả trang</option>
        @foreach ($pages as $pageId => $pageName)
            <option value="{{ $pageId }}" @selected((string) ($filters['category_id'] ?? '') === (string) $pageId)>{{ $pageName }}</option>
        @endforeach
    </select>
@endsection
