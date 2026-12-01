<link rel="stylesheet" href="{{ asset('backend/filemanager.css') }}?v={{ filemtime(public_path('backend/filemanager.css')) }}">
<dialog id="media-library" aria-labelledby="media-title"
    data-icon-base="{{ asset('backend/images') }}"
    data-index="{{ route('filemanagerIndex') }}"
    data-upload="{{ route('filemanagerUpload') }}"
    data-create="{{ route('filemanagerCreateFolder') }}"
    data-rename-folder="{{ route('filemanagerRenameFolder') }}"
    data-rename-file="{{ route('filemanagerRenameFile') }}"
    data-delete-folder="{{ route('filemanagerDeleteFolder') }}"
    data-delete-file="{{ route('filemanagerDeleteFile') }}"
    data-delete-selection="{{ route('filemanagerDeleteSelection') }}"
    data-crop="{{ route('filemanagerCropImage') }}"
    data-token="{{ csrf_token() }}"
    data-storage-key="filemanager-folder-{{ auth()->id() }}">
    <header class="media-heading">
        <div>
            <h2 id="media-title">Quản lý file</h2>
            <p>Quản lý ảnh, tài liệu và thư mục trong thư viện.</p>
        </div>
        <form method="dialog"><button aria-label="Đóng thư viện"><i class="ph ph-x" aria-hidden="true"></i></button></form>
    </header>
    <div class="media-scroll">
        <p id="media-status" role="status"></p>
        <div class="media-grid">
            <aside>
                <h3><i class="ph ph-folder-open" aria-hidden="true"></i> Thư mục</h3>
                <nav id="media-tree" aria-label="Thư mục"></nav>
            </aside>
            <section>
                <header class="media-toolbar">
                    <nav id="media-path" aria-label="Vị trí"></nav>
                    <div>
                        <button type="button" class="media-primary" data-action="upload"><i class="ph ph-upload-simple" aria-hidden="true"></i> Tải tệp lên</button>
                        <button type="button" data-action="create"><i class="ph ph-folder-plus" aria-hidden="true"></i> Tạo thư mục</button>
                        <button type="button" data-action="deleteSelection" class="media-danger" hidden></button>
                        <input type="search" id="media-search" aria-label="Tìm kiếm" placeholder="Tìm kiếm">
                    </div>
                </header>
                <div id="media-items"></div>
            </section>
        </div>
    </div>
</dialog>
<dialog id="media-action" aria-labelledby="media-action-title">
    <form id="media-form">
        <h2 id="media-action-title"></h2>
        <div id="media-fields"></div>
        <p id="media-error" role="alert"></p>
        <progress id="media-progress" max="100" aria-label="Tiến độ tải tệp" hidden></progress>
        <footer>
            <button type="button" id="media-cancel">Hủy</button>
            <button type="submit" id="media-save" class="media-primary">Lưu</button>
        </footer>
    </form>
</dialog>
<dialog id="media-preview" aria-labelledby="media-preview-title">
    <header class="media-heading">
        <h2 id="media-preview-title"></h2>
        <form method="dialog"><button aria-label="Đóng ảnh"><i class="ph ph-x" aria-hidden="true"></i></button></form>
    </header>
    <img alt="">
    <footer><a target="_blank" rel="noopener">Mở ảnh gốc</a></footer>
</dialog>
<script defer src="{{ asset('backend/js/filemanager.js') }}?v={{ filemtime(public_path('backend/js/filemanager.js')) }}"></script>
