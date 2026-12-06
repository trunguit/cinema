(() => {
    const ck = window.CKEDITOR;
    if (!ck) return;

    const basic = {
        Bold: 'bold', Italic: 'italic', Underline: 'underline',
        FontColor: 'fontColor', FontBackgroundColor: 'fontBackgroundColor',
        Alignment: 'alignment', Link: 'link', RemoveFormat: 'removeFormat',
        SourceEditing: 'sourceEditing',
    };
    const full = {
        Heading: 'heading', FontFamily: 'fontFamily', FontSize: 'fontSize',
        Strikethrough: 'strikethrough', Subscript: 'subscript', Superscript: 'superscript',
        List: 'bulletedList', Indent: 'outdent', IndentBlock: null, BlockQuote: 'blockQuote',
        Code: 'code', CodeBlock: 'codeBlock', HorizontalLine: 'horizontalLine',
        Image: null, ImageCaption: null, ImageStyle: null,
        ImageToolbar: null, ImageResize: null,
        Table: 'insertTable', TableToolbar: null, TableProperties: null, TableCellProperties: null,
        MediaEmbed: 'mediaEmbed', SpecialCharacters: 'specialCharacters', SpecialCharactersEssentials: null,
        FindAndReplace: 'findAndReplace', SourceEditing: 'sourceEditing', PasteFromOffice: null,
    };

    function FilemanagerImage(editor) {
        editor.ui.componentFactory.add('filemanagerImage', (locale) => {
            const button = new ck.ButtonView(locale);
            const command = editor.commands.get('insertImage');

            button.set({
                label: 'Chèn ảnh từ thư viện',
                icon: ck.IconImage,
                tooltip: true,
            });
            button.bind('isEnabled').to(command);
            button.on('execute', () => {
                document.getElementById('media-library')?.dispatchEvent(new CustomEvent('filemanager:open', {
                    detail: {
                        opener: button.element,
                        select: (src) => {
                            editor.execute('insertImage', { source: src });
                            editor.editing.view.focus();
                        },
                    },
                }));
            });

            return button;
        });
    }

    function FilemanagerDocument(editor) {
        editor.ui.componentFactory.add('filemanagerDocument', (locale) => {
            const button = new ck.ButtonView(locale);
            const command = editor.commands.get('link');
            button.set({ label: 'Chèn liên kết tài liệu', icon: ck.IconLink, tooltip: true });
            button.bind('isEnabled').to(command);
            button.on('execute', () => {
                document.getElementById('media-library')?.dispatchEvent(new CustomEvent('filemanager:open', {
                    detail: {
                        opener: button.element,
                        documents: true,
                        select: (url, name) => {
                            if (editor.model.document.selection.isCollapsed) {
                                editor.model.change((writer) => {
                                    editor.model.insertContent(writer.createText(name, { linkHref: url }));
                                });
                            } else {
                                editor.execute('link', url);
                            }
                            editor.editing.view.focus();
                        },
                    },
                }));
            });
            return button;
        });
    }

    function initialize(textarea) {
        if (textarea.dataset.editorInitialized) return;
        textarea.dataset.editorInitialized = 'true';
        const expanded = textarea.classList.contains('editor-full');
        const features = expanded ? { ...basic, ...full } : basic;
        const plugins = ['Essentials', 'Paragraph', ...Object.keys(features)].map((name) => ck[name]);
        const toolbar = expanded
            ? ['undo', 'redo', '|', 'heading', '|', 'fontFamily', 'fontSize', 'fontColor', 'fontBackgroundColor',
                '|', 'bold', 'italic', 'underline', 'strikethrough', 'subscript', 'superscript', 'removeFormat',
                '|', 'alignment', 'bulletedList', 'numberedList', 'outdent', 'indent',
                '|', 'link', 'filemanagerDocument', 'filemanagerImage', 'insertTable', 'mediaEmbed', 'blockQuote', 'code', 'codeBlock',
                'horizontalLine', 'specialCharacters', '|', 'findAndReplace', 'sourceEditing']
            : ['undo', 'redo', '|', 'bold', 'italic', 'underline', 'fontColor', 'fontBackgroundColor', 'alignment', 'link', 'filemanagerDocument', 'removeFormat', '|', 'sourceEditing'];

        ck.ClassicEditor.create(textarea, {
            licenseKey: 'GPL',
            language: 'vi',
            plugins,
            toolbar: { items: toolbar, shouldNotGroupWhenFull: false },
            extraPlugins: expanded ? [FilemanagerImage, FilemanagerDocument] : [FilemanagerDocument],
            image: { toolbar: ['imageTextAlternative', 'toggleImageCaption', '|', 'imageStyle:inline', 'imageStyle:block', 'imageStyle:side'] },
            table: { contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells', 'tableProperties', 'tableCellProperties'] },
        }).then((editor) => {
            editor.model.document.on('change:data', () => editor.updateSourceElement());
        }).catch((error) => console.error('Không thể mở trình soạn thảo:', textarea.id, error));
    }

    document.querySelectorAll('textarea.editor-desc, textarea.editor-full').forEach(initialize);
    document.addEventListener('lesson-editor:add', (event) => initialize(event.detail));
})();
