(() => {
    const dialog = document.getElementById('exam-fullscreen-dialog');
    const root = document.documentElement;
    if (!dialog || !document.getElementById('exam-questions') || !root.requestFullscreen) {
        return;
    }

    let leaving = false;
    const leave = () => {
        leaving = true;
        if (document.fullscreenElement) {
            void document.exitFullscreen().catch(() => {});
        }
    };

    const prompt = () => {
        if (!leaving && !document.fullscreenElement && !dialog.open) {
            dialog.showModal();
        }
    };

    dialog.addEventListener('cancel', (event) => event.preventDefault());
    dialog.querySelector('[data-enter-fullscreen]').addEventListener('click', async () => {
        try {
            await root.requestFullscreen();
            dialog.close();
        } catch {
            dialog.querySelector('[data-fullscreen-error]').hidden = false;
        }
    });
    document.addEventListener('fullscreenchange', () => {
        if (!leaving && !document.fullscreenElement && !dialog.open) {
            document.dispatchEvent(new CustomEvent('exam:fullscreen-exit'));
        }
        prompt();
    });
    document.getElementById('exam-questions').addEventListener('submit', leave);
    window.addEventListener('pagehide', () => {
        leaving = true;
    });
    prompt();
})();
