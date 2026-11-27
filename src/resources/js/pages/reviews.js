import L from 'leaflet';

export function initReviewWorkspace() {
    const workspace = document.querySelector('.cp-review-workspace');
    if (!workspace) return;
    workspace.querySelector('[data-review-sort]')?.addEventListener('change', event => event.target.form.requestSubmit());
    const rejection = workspace.querySelector('[data-review-reject-dialog]');
    const reason = workspace.querySelector('#review-reason');
    const openRejection = () => { reason.required = true; rejection.showModal(); reason.focus(); };
    workspace.querySelector('[data-review-reject]')?.addEventListener('click', openRejection);
    workspace.querySelector('[data-review-reject-cancel]')?.addEventListener('click', () => rejection.close());
    rejection?.addEventListener('close', () => { reason.required = false; });
    if (rejection?.dataset.reopen === 'true') openRejection();

    const photoDialog = workspace.querySelector('[data-review-photo-dialog]');
    workspace.querySelectorAll('[data-review-photo]').forEach(button => button.addEventListener('click', () => {
        photoDialog.querySelector('img').src = button.dataset.reviewPhoto;
        photoDialog.showModal();
    }));
    workspace.querySelector('[data-review-photo-close]')?.addEventListener('click', () => photoDialog.close());

    const element = workspace.querySelector('#review-location-map');
    if (!element) return;
    const position = [Number(element.dataset.lat), Number(element.dataset.lng)];
    if (!position.every(Number.isFinite) || Math.abs(position[0]) > 90 || Math.abs(position[1]) > 180) return;
    const map = L.map(element, {scrollWheelZoom: false}).setView(position, 16);
    const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'});
    const warning = workspace.querySelector('[data-review-map-warning]');
    let failed = false;
    tiles.on('loading', () => { failed = false; });
    tiles.on('tileerror', () => { failed = true; warning.hidden = false; });
    tiles.on('load', () => { if (!failed) warning.hidden = true; });
    tiles.addTo(map);
    const icon = L.divIcon({className: 'cp-review-map-pin', html: '<span></span>', iconSize: [30, 38], iconAnchor: [15, 37]});
    L.marker(position, {icon, title: 'Vị trí đề xuất'}).addTo(map);
    new ResizeObserver(() => map.invalidateSize()).observe(element);
}
