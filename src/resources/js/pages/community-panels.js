import {initSavedPage} from './saved.js';
import {initContributionsPage} from './contributions.js';

export function initCommunityPanels({onPlace, onLocate}) {
    const shell = document.querySelector('.cp-map-app');
    const panel = document.getElementById('community-panel');
    const content = document.getElementById('community-content');
    const title = document.getElementById('community-title');
    const closeButton = document.getElementById('close-community');
    const links = [...document.querySelectorAll('[data-map-nav="saved"], [data-map-nav="contributions"]')];
    const cache = new Map();
    const urls = new Map(links.map(link => [link.dataset.mapNav, link.href]));
    const initialKind = document.body.dataset.page;
    if (document.getElementById('personal-panel') && ['saved', 'contributions'].includes(initialKind)) {
        urls.set(initialKind, location.href);
    }
    let current = null;
    let sequence = 0;
    let controller;

    function close(focus = false) {
        panel.hidden = true;
        shell.classList.remove('community-open');
        links.forEach(link => { link.classList.remove('is-active'); link.setAttribute('aria-expanded', 'false'); link.removeAttribute('aria-current'); });
        if (focus) links.find(link => link.dataset.mapNav === current)?.focus();
    }
    function show(kind, notify = true) {
        if (notify) shell.dispatchEvent(new CustomEvent('map-drawer-open', {detail: 'community'}));
        current = kind;
        panel.hidden = false;
        shell.classList.add('community-open');
        title.textContent = kind === 'saved' ? 'Đã lưu' : 'Đóng góp';
        document.querySelector('[data-map-nav="home"]').classList.remove('is-active');
        document.querySelector('[data-map-nav="home"]').removeAttribute('aria-current');
        links.forEach(link => {
            const selected = link.dataset.mapNav === kind;
            link.classList.toggle('is-active', selected);
            link.setAttribute('aria-expanded', String(selected));
            if (selected) link.setAttribute('aria-current', 'page'); else link.removeAttribute('aria-current');
        });
    }
    function render(node) {
        content.replaceChildren(node);
        initSavedPage();
        initContributionsPage();
    }
    async function load(kind, url = urls.get(kind), options = {}) {
        controller?.abort();
        controller = new AbortController();
        const request = ++sequence;
        content.setAttribute('aria-busy', 'true');
        const loading = document.createElement('p');
        loading.textContent = 'Đang tải…';
        content.replaceChildren(loading);
        try {
            const response = await fetch(url, {...options, credentials: 'same-origin', signal: controller.signal, headers: {Accept: 'text/html'}});
            if (!response.ok) throw new Error('Không tải được dữ liệu. Vui lòng thử lại.');
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (request !== sequence) return;
            const fragment = doc.getElementById('personal-panel');
            if (!fragment) {
                if (new URL(response.url).pathname === '/login') {
                    const message = document.createElement('p');
                    message.textContent = 'Đăng nhập để xem danh sách riêng của bạn. ';
                    const login = document.createElement('a'); login.href = response.url; login.textContent = 'Đăng nhập';
                    message.append(login); render(message); return;
                }
                throw new Error('Chưa tải được danh sách. Vui lòng thử lại.');
            }
            const node = document.createElement('div');
            node.append(...fragment.childNodes);
            cache.set(kind, node);
            render(node);
        } catch (error) {
            if (request !== sequence || error.name === 'AbortError') return;
            const message = document.createElement('p'); message.textContent = error.message;
            const retry = document.createElement('button'); retry.type = 'button'; retry.className = 'btn cp-btn-primary'; retry.textContent = 'Thử lại';
            retry.addEventListener('click', () => load(kind, url));
            content.replaceChildren(message, retry);
        } finally {
            if (request === sequence) content.removeAttribute('aria-busy');
        }
    }
    function open(kind = current, focus = true) {
        if (!urls.has(kind)) return;
        show(kind);
        if (cache.has(kind)) {
            sequence++; controller?.abort(); content.removeAttribute('aria-busy');
            render(cache.get(kind));
        } else load(kind);
        if (focus) closeButton.focus();
    }
    links.forEach(link => {
        link.setAttribute('aria-controls', 'community-panel');
        link.setAttribute('aria-expanded', 'false');
        link.addEventListener('click', event => { event.preventDefault(); open(link.dataset.mapNav); });
    });
    closeButton.addEventListener('click', () => close(true));
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || panel.hidden) return;
        if (shell.classList.contains('community-detail-open')) return;
        event.preventDefault(); event.stopImmediatePropagation(); close(true);
    });
    content.addEventListener('click', event => {
        const locate = event.target.closest('.cp-personal-locate');
        if (locate) { onLocate(locate.dataset); return; }
        const link = event.target.closest('a');
        if (!link) return;
        const url = new URL(link.href);
        const place = url.searchParams.get('place');
        if (place && /^\d+$/.test(place)) { event.preventDefault(); onPlace(Number(place)); return; }
        if (url.origin === location.origin && url.pathname === '/') {
            event.preventDefault(); document.querySelector('[data-map-nav="home"]').click(); return;
        }
        if (url.origin === location.origin && ['/saved', '/my-proposals'].includes(url.pathname)) {
            event.preventDefault(); load(current, url.href);
        }
    });
    content.addEventListener('submit', event => {
        const form = event.target;
        if (!form.matches('.cp-saved-place form')) return;
        event.preventDefault();
        cache.delete('saved');
        load('saved', form.action, {method: 'POST', body: new FormData(form)});
    });
    document.getElementById('detail-save-form')?.addEventListener('submit', event => {
        event.preventDefault();
        const form = event.currentTarget;
        const body = new FormData(form);
        cache.delete('saved');
        show('saved');
        load('saved', form.action, {method: 'POST', body});
    });
    const initial = document.getElementById('personal-panel');
    if (initial) {
        const kind = document.body.dataset.page;
        const node = document.createElement('div'); node.append(...initial.childNodes); cache.set(kind, node);
        initial.remove();
        shell.classList.remove('has-personal-panel');
        shell.classList.add('panel-collapsed');
        document.getElementById('map-sidebar').inert = true;
        queueMicrotask(() => open(kind, false));
    }
    return {open, close, resume: () => show(current, false), visible: () => !panel.hidden};
}
