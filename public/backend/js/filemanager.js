(() => {
    const get = (id) => document.getElementById(id);
    const library = get('media-library');
    const action = get('media-action');
    const preview = get('media-preview');
    const fields = get('media-fields');
    const form = get('media-form');
    const search = get('media-search');
    const items = get('media-items');
    const tree = get('media-tree');
    const path = get('media-path');
    const status = get('media-status');
    const save = get('media-save');
    const progress = get('media-progress');
    const error = get('media-error');
    const bulk = library.querySelector('[data-action="deleteSelection"]');
    const selected = new Map();
    let listing;
    let pending;
    let operation;
    let busy = false;
    let opener;
    let onSelect;
    let selectDocument = false;
    let selectionExtension;

    function element(tag, className = '', value = '') {
        const node = document.createElement(tag);
        node.className = className;
        node.textContent = value;
        return node;
    }

    function button(label, symbol, click, iconOnly = false) {
        const control = element('button');
        control.type = 'button';
        control.title = label;
        if (symbol) {
            const icon = element('i', 'ph ph-' + symbol);
            icon.setAttribute('aria-hidden', 'true');
            control.append(icon);
        }
        if (iconOnly) control.setAttribute('aria-label', label);
        else control.append(document.createTextNode(symbol ? ' ' + label : label));
        control.addEventListener('click', click);
        return control;
    }

    async function load(folder, reset = true) {
        pending?.abort();
        const request = new AbortController();
        pending = request;
        status.replaceChildren(document.createTextNode('Đang tải thư viện…'));
        library.querySelector('.media-grid').inert = true;
        try {
            const url = new URL(library.dataset.index);
            if (folder) url.searchParams.set('folder', folder);
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: request.signal });
            if (response.status === 404 && folder) return load('', reset);
            if (!response.ok) throw new Error();
            const result = await response.json();
            if (pending !== request) return;
            listing = result;
            selected.clear();
            if (reset) search.value = '';
            try { localStorage.setItem(library.dataset.storageKey, listing.currentFolder); } catch {}
            status.textContent = listing.imageProcessingAvailable ? '' : 'Có thể tải SVG. Cần bật PHP GD để tải lên và xử lý ảnh raster.';
            render();
        } catch {
            if (request.signal.aborted) return;
            status.replaceChildren(
                document.createTextNode('Không thể tải thư viện. '),
                button('Thử lại', 'arrow-clockwise', () => load(folder, reset)),
            );
            if (folder) status.append(button('Thư mục gốc', 'hard-drives', () => load('')));
        } finally {
            if (pending === request && listing) library.querySelector('.media-grid').inert = false;
        }
    }

    function folderButton(label, folder, symbol) {
        const control = button(label, symbol, () => load(folder));
        if (folder === listing.currentFolder) control.setAttribute('aria-current', 'page');
        return control;
    }

    function render() {
        const folders = listing.folders.slice().sort((a, b) => a.path.localeCompare(b.path, 'vi', { numeric: true }));
        tree.replaceChildren(folderButton('Thư mục gốc', '', 'hard-drives'));
        for (const folder of folders) {
            const control = folderButton(folder.name, folder.path, 'folder');
            control.style.paddingInlineStart = 12 + Math.min(folder.path.split('/').length, 7) * 10 + 'px';
            tree.append(control);
        }
        const trail = listing.currentFolder ? listing.currentFolder.split('/') : [];
        const up = trail.slice(0, -1).join('/');
        path.replaceChildren();
        if (trail.length) path.append(button('Lên một cấp', 'arrow-up', () => load(up), true));
        path.append(folderButton('Thư mục gốc', '', ''));
        trail.forEach((name, index) => {
            path.append(document.createTextNode(' › '), folderButton(name, trail.slice(0, index + 1).join('/'), ''));
        });

        renderItems();
    }

    function updateSelection() {
        bulk.hidden = !selected.size;
        bulk.textContent = 'Xóa đã chọn (' + selected.size + ')';
        items.querySelectorAll('input[type="checkbox"]').forEach((input) => {
            input.disabled = selected.size >= 100 && !input.checked;
        });
    }

    function renderItems() {
        if (!listing) return;
        const prefix = listing.currentFolder ? listing.currentFolder + '/' : '';
        const term = search.value.trim().toLocaleLowerCase('vi');
        const entries = [
            ...listing.folders.filter((folder) => folder.path.slice(0, folder.path.lastIndexOf('/') + 1) === prefix)
                .map((folder) => ({ ...folder, type: 'folder' })),
            ...listing.files.map((file) => ({ ...file, type: 'file' })),
        ].filter((entry) => entry.name.toLocaleLowerCase('vi').includes(term));
        items.replaceChildren();
        if (!entries.length) {
            items.append(element('p', 'media-empty', term ? 'Không tìm thấy kết quả.' : 'Thư mục trống.'));
        } else {
            const grid = element('ul');
            entries.forEach((entry) => grid.append(card(entry)));
            items.append(grid);
        }
        updateSelection();
    }

    function card(entry) {
        const card = element('li');
        const folder = entry.type === 'folder';
        const fieldId = opener?.dataset.filemanagerTarget;
        const target = fieldId ? document.getElementById(fieldId) : null;
        const choosing = (target || onSelect) && !folder && entry.originalUrl
            && (selectDocument ? !entry.previewUrl : entry.previewUrl)
            && (!selectionExtension || entry.name.toLowerCase().endsWith('.' + selectionExtension));
                const open = () => {
            if (folder) load(entry.path);
            else if (entry.previewUrl) showPreview(entry);
            else window.open(entry.originalUrl, '_blank', 'noopener');
        };
        const choose = () => {
            if (onSelect) {
                const select = onSelect;
                library.close();
                select(new URL(entry.originalUrl, window.location.href).pathname, entry.name, entry.path);
                return;
            }
            target.value = entry.path;
            target.dispatchEvent(new CustomEvent('filemanager:select', {
                bubbles: true, detail: { previewUrl: entry.previewUrl },
            }));
            target.dispatchEvent(new Event('change', { bubbles: true }));
            library.close();
        };
        const thumb = folder ? button('Mở ' + entry.name, 'folder', open, true)
            : choosing ? button('Chọn ' + entry.name, '', choose, true) : element('div');
        thumb.className = 'media-thumb';
        if (entry.previewUrl) {
            const image = element('img');
            image.src = entry.originalUrl || entry.previewUrl;
            image.alt = '';
            image.loading = 'lazy';
            thumb.append(image);
        } else if (!folder) {
            const extension = entry.name.split('.').pop().toLowerCase();
            const icons = { pdf: 'pdf', doc: 'word', docx: 'word', xls: 'excel', xlsx: 'excel', ppt: 'powerpoint', pptx: 'powerpoint' };
            if (Object.hasOwn(icons, extension)) {
                const icon = element('img', 'media-document-icon');
                icon.src = library.dataset.iconBase + '/' + icons[extension] + '-icon.svg';
                icon.alt = '';
                thumb.append(icon);
            } else {
                thumb.append(element('i', 'ph ph-file'));
            }
        }
        if (choosing) {
            thumb.classList.add('media-pick');
            thumb.append(element('span', 'media-pick-label', target?.value === entry.path ? 'Đã chọn' : selectDocument ? 'Chọn tài liệu' : 'Chọn ảnh'));
        }
        const label = element('p', 'media-name', entry.name);
        label.title = entry.name;
        const controls = element('div', 'media-tools');
        if (listing.canManageMedia) {
            const check = element('input');
            check.type = 'checkbox';
            check.checked = selected.has(entry.path);
            check.setAttribute('aria-label', 'Chọn ' + entry.name);
            check.addEventListener('change', () => {
                if (check.checked) selected.set(entry.path, entry);
                else selected.delete(entry.path);
                updateSelection();
            });
            controls.append(check);
        }
        if (folder || entry.originalUrl) controls.append(button('Xem ' + entry.name, 'eye', open, true));
        if (listing.canManageMedia) {
            controls.append(button('Đổi tên ' + entry.name, 'pencil-simple', () => openAction(folder ? 'renameFolder' : 'renameFile', entry), true));
            if (entry.canCrop && entry.originalUrl && listing.imageProcessingAvailable) {
                controls.append(button('Cắt ảnh ' + entry.name, 'crop', () => openAction('crop', entry), true));
            }
            const remove = button('Xóa ' + entry.name, 'trash', () => openAction(folder ? 'deleteFolder' : 'deleteFile', entry), true);
            remove.classList.add('media-danger');
            controls.append(remove);
        }
        card.append(thumb, label, controls);
        return card;
    }

    function showPreview(entry) {
        get('media-preview-title').textContent = entry.name;
        const image = preview.querySelector('img');
        image.src = entry.originalUrl;
        image.alt = entry.name;
        preview.querySelector('a').href = entry.originalUrl;
        preview.showModal();
    }

    const operations = {
        upload: ['Tải tệp lên', 'POST', 'Chọn hoặc kéo thả ảnh, Word, Excel, PDF hoặc PowerPoint (tối đa 10 MB mỗi tệp).'],
        create: ['Tạo thư mục', 'POST', 'Nhập tên thư mục mới.'],
        renameFolder: ['Đổi tên thư mục', 'PATCH', 'Nhập tên mới cho thư mục.'],
        renameFile: ['Đổi tên ảnh', 'PATCH', 'Nhập tên mới. Phần mở rộng của ảnh được giữ lại.'],
        deleteFolder: ['Xóa thư mục', 'DELETE', 'Toàn bộ nội dung bên trong thư mục sẽ bị xóa.'],
        deleteFile: ['Xóa ảnh', 'DELETE', 'Ảnh sẽ bị xóa khỏi thư viện.'],
        deleteSelection: ['Xóa các mục đã chọn', 'DELETE', 'Nếu chọn thư mục, toàn bộ nội dung bên trong sẽ bị xóa.'],
        crop: ['Cắt ảnh', 'POST', 'Kéo để chọn vùng cắt hoặc nhập các giá trị phần trăm.'],
    };

    function field(container, label, name, type) {
        const wrapper = element('label', '', label);
        const input = element('input');
        input.name = name;
        input.type = type;
        input.required = true;
        wrapper.append(input);
        container.append(wrapper);
        return input;
    }

    function openAction(key, entry) {
        if (!listing?.canManageMedia) return;
        const [title, method, description] = operations[key];
        operation = { key, method, entry };
        get('media-action-title').textContent = title;
        fields.replaceChildren(element('p', 'media-description', description));
        error.textContent = '';
        progress.hidden = true;
        save.disabled = key === 'crop';
        save.textContent = method === 'DELETE' ? 'Xác nhận xóa' : key === 'upload' ? 'Tải tệp lên' : 'Lưu';
        save.classList.toggle('media-delete', method === 'DELETE');
        if (key === 'deleteSelection') {
            const list = element('ul');
            selected.forEach((entry) => list.append(element('li', '', entry.name)));
            fields.append(list);
        } else if (method === 'DELETE') {
            fields.append(element('p', '', entry.name));
        } else if (key === 'upload') {
            buildDropzone();
        } else if (key === 'crop') {
            buildCrop(entry.originalUrl);
        } else {
            const name = field(fields, key === 'renameFile' ? 'Tên ảnh' : 'Tên thư mục', 'name', 'text');
            name.maxLength = 100;
            name.value = key === 'renameFile' ? entry.name.replace(/\.[^.]+$/, '') : entry?.name ?? '';
        }
        action.showModal();
    }

    function buildCrop(url) {
        const stage = element('div', 'media-crop');
        const image = element('img');
        image.alt = '';
        image.draggable = false;
        const marker = element('span');
        const panel = element('div', 'media-crop-inputs');
        fields.append(stage, panel);
        stage.append(image, marker);
        const controls = [
            ['x', 'Trái', 0], ['y', 'Trên', 0], ['width', 'Rộng', 100], ['height', 'Cao', 100],
        ].map(([key, label, value]) => {
            const input = field(panel, label, 'crop[' + key + ']', 'number');
            input.min = value ? 1 : 0;
            input.max = value ? 100 : 99;
            input.value = value;
            input.addEventListener('change', update);
            return input;
        });

        function update() {
            const values = controls.map((input) => Math.max(Number(input.min), Math.min(Number(input.max), input.valueAsNumber || 0)));
            values[2] = Math.min(values[2], 100 - values[0]);
            values[3] = Math.min(values[3], 100 - values[1]);
            controls.forEach((input, index) => { input.value = values[index]; });
            [marker.style.left, marker.style.top, marker.style.width, marker.style.height] = values.map((value) => value + '%');
        }

        function position(event) {
            const rect = stage.getBoundingClientRect();
            return [event.clientX - rect.left, event.clientY - rect.top].map((distance, axis) =>
                Math.round(Math.min(100, Math.max(0, 100 * distance / (axis ? rect.height : rect.width)))),
            );
        }

        let start;
        stage.addEventListener('pointerdown', (event) => {
            if (event.button !== 0 || !event.isPrimary || save.disabled) return;
            stage.setPointerCapture(event.pointerId);
            start = position(event);
        });
        stage.addEventListener('pointermove', (event) => {
            if (!start || !stage.hasPointerCapture(event.pointerId)) return;
            const [x, y] = position(event);
            [Math.min(start[0], x, 99), Math.min(start[1], y, 99), Math.abs(start[0] - x), Math.abs(start[1] - y)]
                .forEach((value, index) => { controls[index].value = value; });
            update();
        });
        stage.addEventListener('lostpointercapture', () => { start = undefined; });
        image.addEventListener('load', () => { if (fields.contains(image)) save.disabled = false; });
        image.addEventListener('error', () => { if (fields.contains(image)) error.textContent = 'Không thể tải ảnh để cắt.'; });
        image.src = url;
        update();
    }

    function buildDropzone() {
        const zone = element('div', 'media-dropzone');
        const input = element('input');
        input.type = 'file';
        input.hidden = true;
        const trigger = button('Chọn tệp từ máy', 'cloud-arrow-up', () => input.click());
        trigger.className = 'media-drop-trigger';
        trigger.append(element('span', 'media-drop-hint', 'Hoặc kéo thả nhiều tệp vào đây'));
        zone.append(input, trigger);
        input.multiple = true;
        input.accept = 'image/jpeg,image/png,image/gif,image/webp,image/svg+xml,.svg,.doc,.docx,.xls,.xlsx,.pdf,.ppt,.pptx';
        const names = element('ul');
        fields.append(zone, names);
        operation.files = [];
        save.disabled = true;

        function choose(files) {
            operation.files = Array.from(files);
            save.disabled = !operation.files.length;
            names.replaceChildren(...operation.files.map((file) => element('li', '', file.name)));
        }

        input.addEventListener('change', () => choose(input.files));
        zone.addEventListener('dragover', (event) => {
            event.preventDefault();
            zone.classList.add('media-drop-active');
        });
        zone.addEventListener('dragleave', (event) => {
            if (!zone.contains(event.relatedTarget)) zone.classList.remove('media-drop-active');
        });
        zone.addEventListener('drop', (event) => {
            event.preventDefault();
            zone.classList.remove('media-drop-active');
            input.value = '';
            choose(event.dataTransfer.files);
        });
    }

    async function uploadQueue() {
        const failures = [];
        for (const [index, file] of operation.files.entries()) {
            save.textContent = 'Đang tải ' + (index + 1) + '/' + operation.files.length + '…';
            progress.hidden = false;
            progress.value = 0;
            const payload = new FormData();
            payload.set('folder', listing.currentFolder);
            payload.set('image', file);
            try {
                await send(payload);
            } catch (failure) {
                failures.push({ file, message: failure.message });
            }
        }

        if (failures.length) {
            operation.files = failures.map(({ file }) => file);
            fields.querySelector('ul').replaceChildren(...failures.map(({ file }) => element('li', '', file.name)));
            const input = fields.querySelector('input[type="file"]');
            input.value = '';
            await load(listing.currentFolder, false);
            throw new Error(failures.map(({ file, message }) => file.name + ': ' + message).join('\n'));
        }
    }

    function send(data) {
        return new Promise((resolve, reject) => {
            const request = new XMLHttpRequest();
            request.open('POST', library.dataset[operation.key]);
            request.setRequestHeader('Accept', 'application/json');
            request.setRequestHeader('X-CSRF-TOKEN', library.dataset.token);
            request.responseType = 'json';
            if (operation.key === 'upload') {
                request.upload.addEventListener('progress', (event) => {
                    if (!event.lengthComputable) return;
                    progress.hidden = false;
                    progress.value = 100 * event.loaded / event.total;
                });
            }
            request.addEventListener('load', () => {
                if (request.status >= 200 && request.status < 300 && request.response?.saved) resolve();
                else reject(new Error(Object.values(request.response?.errors ?? {}).flat()[0]
                    ?? request.response?.message ?? 'Không thể lưu thay đổi.'));
            });
            request.addEventListener('error', () => reject(new Error('Mất kết nối. Hãy thử lại.')));
            request.send(data);
        });
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (busy || save.disabled) return;
        const data = new FormData(form);
        data.set('folder', listing.currentFolder);
        if (operation.method !== 'POST') data.set('_method', operation.method);
        if (operation.entry) data.set('target', operation.entry.name);
        if (operation.key === 'deleteSelection') {
            Array.from(selected.values()).forEach((entry, index) => {
                data.set('selection[' + index + '][name]', entry.name);
                data.set('selection[' + index + '][type]', entry.type);
            });
        }
        busy = true;
        save.disabled = true;
        const cancel = get('media-cancel');
        cancel.disabled = true;
        fields.inert = true;
        error.textContent = '';
        const label = save.textContent;
        save.textContent = 'Đang lưu…';
        try {
            if (operation.key === 'upload') await uploadQueue();
            else await send(data);
            action.close();
            await load(listing.currentFolder, false);
        } catch (failure) {
            error.textContent = failure.message;
        } finally {
            busy = false;
            fields.inert = false;
            cancel.disabled = false;
            save.disabled = false;
            save.textContent = label;
        }
    });

    get('media-cancel').addEventListener('click', () => action.close());
    action.addEventListener('cancel', (event) => { if (busy) event.preventDefault(); });
    search.addEventListener('input', renderItems);
    library.querySelectorAll('[data-action]').forEach((control) => {
        control.addEventListener('click', () => openAction(control.dataset.action));
    });
    document.querySelectorAll('[data-open-filemanager]').forEach((control) => {
        control.addEventListener('click', (event) => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            openLibrary(control);
        });
    });

    function openLibrary(control, select, documents = false, extension) {
        if (library.open) return;
        opener = control;
        onSelect = select;
        selectDocument = documents;
        selectionExtension = extension;
        library.showModal();
        let folder = '';
        try { folder = localStorage.getItem(library.dataset.storageKey) ?? ''; } catch {}
        load(folder);
    }

    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-document-pdf-pick]');
        const remove = event.target.closest('[data-document-pdf-remove]');
        if (!opener && !remove) return;

        const picker = (opener || remove).closest('[data-document-pdf-picker]');
        const input = picker.querySelector('input');
        const label = picker.querySelector('[data-document-pdf-label]');
        const clear = picker.querySelector('[data-document-pdf-remove]');
        if (remove) {
            input.value = '';
            label.textContent = 'Chọn PDF';
            label.title = '';
            clear.hidden = true;
            picker.querySelector('[data-document-pdf-pick]').focus();
            return;
        }

        openLibrary(opener, (_url, name, path) => {
            input.value = path;
            label.textContent = name;
            label.title = name;
            clear.hidden = false;
        }, true, 'pdf');
    });

    library.addEventListener('filemanager:open', (event) => {
        openLibrary(event.detail.opener, event.detail.select, event.detail.documents, event.detail.extension);
    });

    document.querySelectorAll('[data-image-picker]').forEach((picker) => {
        const input = picker.querySelector('input');
        const image = picker.querySelector('[data-image-preview]');
        const placeholder = picker.querySelector('[data-image-placeholder]');
        const remove = picker.querySelector('[data-image-remove]');

        input.addEventListener('filemanager:select', (event) => {
            image.src = event.detail.previewUrl;
            image.hidden = false;
            placeholder.hidden = true;
            remove.hidden = false;
        });
        remove.addEventListener('click', () => {
            input.value = '';
            image.removeAttribute('src');
            image.hidden = true;
            placeholder.hidden = false;
            remove.hidden = true;
            picker.querySelector('[data-open-filemanager]').focus();
        });
    });

    library.addEventListener('close', () => {
        pending?.abort();
        onSelect = undefined;
        opener?.focus();
    });
})();
