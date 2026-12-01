(() => {
    const toggle = document.querySelector('.mobile-menu-toggle');
    const drawer = document.getElementById('mobile-navigation');
    if (!toggle || !drawer?.showModal) return;

    const desktop = window.matchMedia('(min-width: 64rem)');
    toggle.hidden = false;

    toggle.addEventListener('click', () => {
        drawer.showModal();
        toggle.setAttribute('aria-expanded', 'true');
    });
    drawer.addEventListener('close', () => {
        toggle.setAttribute('aria-expanded', 'false');
    });
    drawer.addEventListener('click', (event) => {
        if (event.target.closest('a[href^="#"]')) drawer.close();
        if (event.target === drawer && event.clientX > drawer.getBoundingClientRect().right) drawer.close();
    });
    desktop.addEventListener('change', () => {
        if (desktop.matches && drawer.open) drawer.close();
    });
})();
