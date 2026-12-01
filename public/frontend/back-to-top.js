(() => {
    const button = document.getElementById('back-to-top');
    if (!button) {
        return;
    }

    const threshold = 400;
    let ticking = false;
    const sync = () => {
        ticking = false;
        button.hidden = window.scrollY < threshold;
    };

    window.addEventListener('scroll', () => {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(sync);
        }
    }, {passive: true});
    button.addEventListener('click', () => {
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({top: 0, behavior: reduce ? 'auto' : 'smooth'});
    });
    sync();
})();
