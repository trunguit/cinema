@extends('backend.layouts.main')

@section('title', 'Quản lý file')

@section('content')
    <h1>Quản lý file</h1>

    <nav aria-label="Đường dẫn thư mục">
        <a href="{{ route('filemanagerIndex') }}">Thư viện</a>
        <?php $ancestor = ''; ?>
        @foreach ($currentFolder === '' ? [] : explode('/', $currentFolder) as $segment)
            <?php $ancestor = ltrim($ancestor.'/'.$segment, '/'); ?>
            / <a href="{{ route('filemanagerIndex', ['folder' => $ancestor]) }}">{{ $segment }}</a>
        @endforeach
    </nav>

    <section class="row" aria-label="Thêm ảnh và thư mục">
        <form method="POST" enctype="multipart/form-data" action="{{ route('filemanagerUpload') }}">
            @csrf
            <input type="hidden" name="folder" value="{{ $currentFolder }}">
            <label>Tệp <input type="file" name="image" accept=".jpg,.jpeg,.png,.gif,.webp,.svg,.doc,.docx,.xls,.xlsx,.pdf,.ppt,.pptx" required></label>
            <button>Tải tệp lên</button>
        </form>
        <form method="POST" action="{{ route('filemanagerCreateFolder') }}">
            @csrf
            <input type="hidden" name="folder" value="{{ $currentFolder }}">
            <label>Tên thư mục <input name="name" maxlength="100" required></label>
            <button>Tạo thư mục</button>
        </form>
    </section>

    <form id="bulk-delete" method="POST" action="{{ route('filemanagerDeleteSelection') }}">
        @csrf
        @method('DELETE')
        <input type="hidden" name="folder" value="{{ $currentFolder }}">
    </form>

    @php
        $entries = [];
        foreach ($folders as $folder) {
            $parent = str_contains($folder['path'], '/') ? dirname($folder['path']) : '';
            if ($parent === $currentFolder) {
                $entries[] = $folder + ['type' => 'folder'];
            }
        }
        foreach ($files as $file) {
            $entries[] = $file + ['type' => 'file'];
        }
    @endphp

    @if ($entries)
        <details>
            <summary>Xóa nhiều mục</summary>
            <p>Đánh dấu các mục cần xóa. Xóa thư mục sẽ xóa nội dung bên trong.</p>
            <button form="bulk-delete">Xóa các mục đã chọn</button>
        </details>
    @endif

    <div class="grid">
        @forelse ($entries as $entry)
            <?php $isFolder = $entry['type'] === 'folder'; ?>
            <article>
                <label>
                    <input type="checkbox" form="bulk-delete" name="selected[{{ $entry['type'] }}][]" value="{{ $entry['name'] }}">
                    Chọn {{ $entry['name'] }}
                </label>
                @if ($isFolder)
                    <p><a href="{{ route('filemanagerIndex', ['folder' => $entry['path']]) }}">Mở thư mục</a></p>
                @elseif ($entry['previewUrl'])
                    <a href="{{ $entry['originalUrl'] }}"><img src="{{ $entry['previewUrl'] }}" alt="{{ $entry['name'] }}" loading="lazy"></a>
                @elseif ($entry['originalUrl'])
                    <a href="{{ $entry['originalUrl'] }}" target="_blank" rel="noopener">Mở tài liệu</a>
                @endif

                <details>
                    <summary>Đổi tên</summary>
                    <form method="POST" action="{{ route($isFolder ? 'filemanagerRenameFolder' : 'filemanagerRenameFile') }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="folder" value="{{ $currentFolder }}">
                        <input type="hidden" name="target" value="{{ $entry['name'] }}">
                        <label>Tên mới <input name="name" maxlength="100" required></label>
                        <button>Lưu</button>
                    </form>
                </details>
                @if (! $isFolder && $imageProcessingAvailable && $entry['canCrop'])
                    <details>
                        <summary>Cắt ảnh</summary>
                        <form method="POST" action="{{ route('filemanagerCropImage') }}">
                            @csrf
                            <input type="hidden" name="folder" value="{{ $currentFolder }}">
                            <input type="hidden" name="target" value="{{ $entry['name'] }}">
                            <p>Tọa độ và kích thước tính theo phần trăm của ảnh.</p>
                            <label>Trái <input type="number" name="crop[x]" min="0" max="99" value="0" required></label>
                            <label>Trên <input type="number" name="crop[y]" min="0" max="99" value="0" required></label>
                            <label>Rộng <input type="number" name="crop[width]" min="1" max="100" value="100" required></label>
                            <label>Cao <input type="number" name="crop[height]" min="1" max="100" value="100" required></label>
                            <button>Cắt ảnh</button>
                        </form>
                    </details>
                @endif
                <details>
                    <summary>Xóa</summary>
                    <form method="POST" action="{{ route($isFolder ? 'filemanagerDeleteFolder' : 'filemanagerDeleteFile') }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="folder" value="{{ $currentFolder }}">
                        <input type="hidden" name="target" value="{{ $entry['name'] }}">
                        <button>{{ $isFolder ? 'Xóa thư mục và nội dung' : 'Xóa file' }}</button>
                    </form>
                </details>
            </article>
        @empty
            <p>Thư mục trống.</p>
        @endforelse
    </div>
@endsection
