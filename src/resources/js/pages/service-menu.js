export function initServiceMenu() {
    const button = document.getElementById('open-services');
    const menu = document.getElementById('services-panel');
    const closeButton = document.getElementById('close-services');
    const shell = document.querySelector('.cp-map-app');
    button.setAttribute('aria-controls', 'services-panel');
    button.setAttribute('aria-expanded', 'false');
    function close(restoreFocus = true) {
        const wasOpen = !menu.hidden;
        menu.hidden = true;
        shell.classList.remove('services-open');
        button.setAttribute('aria-expanded', 'false');
        button.classList.remove('is-active');
        button.removeAttribute('aria-current');
        if (wasOpen && !shell.classList.contains('community-open')) {
            const current = document.querySelector(`[data-map-nav="${document.body.dataset.page}"]`) || document.querySelector('[data-map-nav="home"]');
            current?.classList.add('is-active');
            current?.setAttribute('aria-current', 'page');
        }
        if (restoreFocus && button.getClientRects().length) button.focus();
    }
    function open(focus = true, notify = true) {
        if (notify) shell.dispatchEvent(new CustomEvent('map-drawer-open', {detail: 'services'}));
        menu.hidden = false;
        shell.classList.add('services-open');
        button.setAttribute('aria-expanded', 'true');
        document.querySelectorAll('[data-map-nav]').forEach(link => {
            link.classList.remove('is-active');
            link.removeAttribute('aria-current');
        });
        button.classList.add('is-active');
        button.setAttribute('aria-current', 'page');
        if (focus) (menu.querySelector('.cp-category-chip') || closeButton).focus();
    }
    button.addEventListener('click', event => {
        event.preventDefault();
        if (menu.hidden) open(); else close();
    });
    closeButton.addEventListener('click', () => close());
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || menu.hidden) return;
        if (shell.classList.contains('community-detail-open')) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        close();
    });
    if (new URLSearchParams(location.search).get('services') === '1') open(false);
    return {close, open, resume: () => open(false, false)};
}
