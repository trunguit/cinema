(() => {
    const extensions = /\.(?:pdf|docx?|xlsx?|pptx?)$/i;

    document.querySelectorAll('.article-body a[href]').forEach((link) => {
        const url = new URL(link.href);
        if (!['http:', 'https:'].includes(url.protocol)
            || !url.pathname.startsWith('/storage/media/files/')
            || !extensions.test(url.pathname)) {
            return;
        }

        link.target = '_blank';
        link.relList.add('noopener', 'noreferrer');
    });
})();
