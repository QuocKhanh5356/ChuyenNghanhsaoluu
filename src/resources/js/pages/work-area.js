import L from 'leaflet';

export function addWorkAreaControl(map) {
    const storageKey = 'startmap.work-area.v1';
    const layers = L.layerGroup().addTo(map);
    let center = null;
    let radius = 1000;
    let choosing = false;
    let visible = true;
    let circle;
    let marker;
    let panel;
    let toggle;
    let status;
    let output;
    let decrease;
    let increase;
    let changeCenter;
    const formatRadius = () => radius >= 1000
        ? `${(radius / 1000).toLocaleString('vi-VN', {maximumFractionDigits: 2})} km`
        : `${radius} m`;

    function save() {
        try {
            if (center) localStorage.setItem(storageKey, JSON.stringify({lat: center.lat, lng: center.lng, radius, visible}));
            else localStorage.removeItem(storageKey);
        } catch { /* The tool also works when browser storage is unavailable. */ }
    }
    function refresh() {
        output.textContent = formatRadius();
        decrease.disabled = !center || radius <= 100;
        increase.disabled = !center || radius >= 20000;
        changeCenter.hidden = !center;
        const visibilityButton = panel.querySelector('[data-area-visibility]');
        visibilityButton.disabled = !center;
        visibilityButton.textContent = visible ? 'Tạm ẩn vùng' : 'Hiện lại vùng';
        visibilityButton.setAttribute('aria-pressed', String(!visible));
        toggle.classList.toggle('has-area', Boolean(center) && visible);
        status.textContent = choosing ? 'Nhấn lên bản đồ để chọn tâm.' : center ? (visible ? 'Kéo chấm tâm để di chuyển vùng.' : 'Vùng đang tạm ẩn, tâm và bán kính vẫn được giữ.') : 'Chọn tâm để khoanh vùng làm việc.';
        map.getContainer().classList.toggle('is-selecting-work-area', choosing);
    }
    function draw() {
        if (!center) return;
        if (visible && !map.hasLayer(layers)) layers.addTo(map);
        if (!visible && map.hasLayer(layers)) map.removeLayer(layers);
        if (!circle) {
            circle = L.circle(center, {className: 'cp-work-area-circle', radius, color: '#28758e', weight: 2, dashArray: '7 5', fillColor: '#52a8cc', fillOpacity: .09, interactive: false}).addTo(layers);
            marker = L.marker(center, {
                draggable: true,
                title: 'Tâm vùng làm việc — kéo để di chuyển',
                keyboard: true,
                icon: L.divIcon({className: 'cp-work-area-center', html: '<span aria-hidden="true"></span>', iconSize: [24, 24], iconAnchor: [12, 12]}),
            }).addTo(layers);
            marker.on('drag', () => { center = marker.getLatLng().wrap(); circle.setLatLng(center); });
            marker.on('dragend', () => { save(); refresh(); });
        }
        circle.setLatLng(center).setRadius(radius);
        marker.setLatLng(center);
        save();
        refresh();
    }
    function close() {
        choosing = false;
        panel.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        refresh();
    }
    function beginChoosing() {
        visible = true;
        if (center) draw();
        choosing = true;
        refresh();
        map.getContainer().focus({preventScroll: true});
    }
    function onPreclick(event) {
        if (choosing && event.originalEvent) event.originalEvent.startMapWorkArea = true;
    }
    function onMapClick(event) {
        if (!choosing) return;
        center = event.latlng.wrap();
        choosing = false;
        draw();
    }
    function onEscape(event) {
        if (event.key !== 'Escape' || panel.hidden) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        close();
        toggle.focus();
    }
    function onMapKeydown(event) {
        if (!choosing || event.key !== 'Enter') return;
        event.preventDefault();
        center = map.getCenter().wrap();
        choosing = false;
        draw();
        toggle.focus();
    }

    const control = new L.Control({position: 'topright'});
    control.onAdd = () => {
        const container = L.DomUtil.create('div', 'cp-work-area-control');
        container.innerHTML = `
            <button type="button" class="cp-work-area-toggle" aria-label="Khoanh vùng làm việc" title="Khoanh vùng làm việc" aria-expanded="false" aria-controls="work-area-panel"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8" stroke-dasharray="3 3"/><circle cx="12" cy="12" r="2"/><path d="M12 1v3m0 16v3M1 12h3m16 0h3"/></svg></button>
            <section id="work-area-panel" aria-label="Vùng làm việc" hidden>
                <div class="cp-work-area-heading"><strong>Vùng làm việc</strong><button type="button" data-area-close aria-label="Đóng công cụ khoanh vùng">×</button></div>
                <p data-area-status role="status" aria-live="polite"></p>
                <div class="cp-work-area-radius"><button type="button" data-area-decrease aria-label="Giảm bán kính vòng tròn">−</button><span>Bán kính<output data-area-radius aria-live="polite"></output></span><button type="button" data-area-increase aria-label="Tăng bán kính vòng tròn">+</button></div>
                <button type="button" class="cp-work-area-visibility" data-area-visibility aria-pressed="false">Tạm ẩn vùng</button>
                <div class="cp-work-area-footer"><button type="button" data-area-center>Đổi tâm</button><button type="button" data-area-clear>Xóa vùng</button></div>
            </section>`;
        panel = container.querySelector('#work-area-panel');
        toggle = container.querySelector('.cp-work-area-toggle');
        status = container.querySelector('[data-area-status]');
        output = container.querySelector('[data-area-radius]');
        decrease = container.querySelector('[data-area-decrease]');
        increase = container.querySelector('[data-area-increase]');
        changeCenter = container.querySelector('[data-area-center]');
        toggle.addEventListener('click', () => {
            if (!panel.hidden) { close(); return; }
            panel.hidden = false;
            toggle.setAttribute('aria-expanded', 'true');
            if (!center) beginChoosing(); else refresh();
        });
        container.querySelector('[data-area-close]').addEventListener('click', () => { close(); toggle.focus(); });
        changeCenter.addEventListener('click', beginChoosing);
        container.querySelector('[data-area-visibility]').addEventListener('click', () => {
            if (!center) return;
            choosing = false;
            visible = !visible;
            draw();
        });
        decrease.addEventListener('click', () => { radius = Math.max(100, radius - 250); draw(); });
        increase.addEventListener('click', () => { radius = Math.min(20000, radius + 250); draw(); });
        container.querySelector('[data-area-clear]').addEventListener('click', () => {
            layers.clearLayers(); center = null; circle = null; marker = null; radius = 1000; visible = true;
            save(); close(); toggle.focus();
        });
        L.DomEvent.disableClickPropagation(container);
        L.DomEvent.disableScrollPropagation(container);
        try {
            const saved = JSON.parse(localStorage.getItem(storageKey));
            if (saved && Number.isFinite(saved.lat) && Math.abs(saved.lat) <= 90 && Number.isFinite(saved.lng) && Math.abs(saved.lng) <= 180 && Number.isFinite(saved.radius) && saved.radius >= 100 && saved.radius <= 20000) {
                center = L.latLng(saved.lat, saved.lng); radius = saved.radius; visible = saved.visible !== false;
            }
        } catch { /* Ignore invalid or inaccessible saved settings. */ }
        if (center) draw(); else refresh();
        map.on('preclick', onPreclick);
        map.on('click', onMapClick);
        document.addEventListener('keydown', onEscape, true);
        map.getContainer().addEventListener('keydown', onMapKeydown);
        return container;
    };
    control.onRemove = () => {
        map.off('preclick', onPreclick);
        map.off('click', onMapClick);
        document.removeEventListener('keydown', onEscape, true);
        map.getContainer().removeEventListener('keydown', onMapKeydown);
        map.getContainer().classList.remove('is-selecting-work-area');
        layers.remove();
    };
    control.getAreaBounds = () => visible ? circle?.getBounds() ?? null : null;
    return control.addTo(map);
}
