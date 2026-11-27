import L from 'leaflet';
import {createCategorySymbol} from './category-icons.js';
import {initPlaceEditor} from './place-editor.js';
import {initReviewWorkspace} from './reviews.js';

export function initAdminPage() {
    initPlaceEditor();
    initReviewWorkspace();
    document.querySelectorAll('[data-service-slug]').forEach(slot => {
        slot.replaceChildren(createCategorySymbol({slug: slot.dataset.serviceSlug, name: slot.dataset.serviceName || slot.dataset.serviceSlug, icon_url: slot.dataset.serviceImage}));
    });
    const adminFrame = document.querySelector('.cp-admin-frame');
    const adminToggle = document.querySelector('.cp-admin-edge-toggle');
    const adminNavigation = document.getElementById('admin-navigation');
    if (adminFrame && adminToggle && adminNavigation) {
        const narrowScreen = window.matchMedia('(max-width: 800px)');
        const setCollapsed = collapsed => {
            adminFrame.classList.toggle('is-menu-collapsed', collapsed);
            adminNavigation.inert = collapsed;
            adminToggle.setAttribute('aria-expanded', String(!collapsed));
            const label = collapsed ? 'Mở menu quản trị' : 'Thu gọn menu quản trị';
            adminToggle.setAttribute('aria-label', label);
            adminToggle.title = label;
            window.dispatchEvent(new Event('resize'));
        };
        adminToggle.addEventListener('click', () => setCollapsed(!adminFrame.classList.contains('is-menu-collapsed')));
        narrowScreen.addEventListener('change', () => { if (narrowScreen.matches) setCollapsed(false); });
        adminFrame.addEventListener('transitionend', event => {
            if (event.propertyName === 'grid-template-columns') window.dispatchEvent(new Event('resize'));
        });
    }

    const placesList = document.getElementById('managed-places');
    document.querySelectorAll('[data-toggle-places]').forEach(button => {
        button.addEventListener('click', () => {
            if (!placesList) return;
            placesList.hidden = !placesList.hidden;
            const serviceDetails = placesList.closest('[data-service-details]');
            if (serviceDetails) serviceDetails.hidden = placesList.hidden;
            const expanded = !placesList.hidden;
            const label = expanded ? 'Thu gọn danh sách địa điểm' : 'Mở danh sách địa điểm';
            document.querySelectorAll('[data-toggle-places]').forEach(toggle => {
                toggle.setAttribute('aria-expanded', String(expanded));
                toggle.setAttribute('aria-label', label);
                toggle.title = label;
            });
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', event => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    document.querySelectorAll('[data-service-status], [data-place-status]').forEach(form => {
        const isPlace = form.hasAttribute('data-place-status');
        const stateField = isPlace ? 'is_public' : 'is_active';
        const button = form.querySelector('button');
        const feedback = form.querySelector('[data-service-status-feedback]');
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (button.disabled) return;
            button.disabled = true; button.setAttribute('aria-busy', 'true'); feedback.textContent = '';
            try {
                const response = await fetch(form.action, {method: 'POST', credentials: 'same-origin', headers: {Accept: 'application/json'}, body: new FormData(form)});
                const result = await response.json();
                if (!response.ok) throw new Error(Object.values(result.errors || {}).flat()[0] || 'Không đổi được trạng thái. Vui lòng tải lại trang.');
                const active = result[stateField];
                button.classList.toggle('is-paused', !active);
                button.setAttribute('aria-pressed', String(active));
                button.setAttribute('aria-label', `${active ? 'Tạm dừng' : 'Kích hoạt'} ${isPlace ? `địa điểm ${form.dataset.placeName}` : `dịch vụ ${form.dataset.serviceName}`}`);
                button.querySelector('[data-status-label]').textContent = active ? 'Hoạt động' : 'Tạm dừng';
                form.querySelector(`[name="${stateField}"]`).value = active ? '0' : '1';
                form.closest('tr').querySelectorAll('[name="revision"]').forEach(input => { input.value = result.revision; });
            } catch (error) {
                feedback.textContent = error instanceof SyntaxError ? 'Phiên làm việc đã thay đổi. Vui lòng tải lại trang.' : error.message;
            } finally { button.disabled = false; button.removeAttribute('aria-busy'); }
        });
    });

    const mapElement = document.getElementById('admin-place-map');
    if (!mapElement) return;
    const latitude = document.getElementById('admin-latitude');
    const longitude = document.getElementById('admin-longitude');
    const status = document.getElementById('admin-location-status');
    const chooseCenter = document.getElementById('choose-map-center');
    const lat = latitude.value.trim() === '' ? NaN : Number(latitude.value);
    const lng = longitude.value.trim() === '' ? NaN : Number(longitude.value);
    const hasPosition = Number.isFinite(lat) && Math.abs(lat) <= 90 && Number.isFinite(lng) && Math.abs(lng) <= 180;
    const map = L.map(mapElement).setView(hasPosition ? [lat, lng] : [9.934, 106.345], hasPosition ? 15 : 13);
    const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    });
    let failures = 0;
    tiles.on('loading', () => { failures = 0; });
    tiles.on('tileerror', () => { failures++; document.getElementById('admin-map-warning').hidden = false; });
    tiles.on('load', () => { if (!failures) document.getElementById('admin-map-warning').hidden = true; });
    tiles.addTo(map);

    let marker;
    const icon = L.divIcon({className: 'cp-admin-map-pin', html: '<span aria-hidden="true">●</span>', iconSize: [32, 40], iconAnchor: [16, 38]});
    function choose(position) {
        const point = L.latLng(position.lat, position.lng).wrap();
        if (!Number.isFinite(point.lat) || Math.abs(point.lat) > 90) return;
        latitude.value = point.lat.toFixed(6);
        longitude.value = point.lng.toFixed(6);
        if (marker) marker.setLatLng(point);
        else {
            marker = L.marker(point, {icon, draggable: true, title: 'Vị trí địa điểm; có thể kéo để điều chỉnh'}).addTo(map);
            marker.on('dragend', () => choose(marker.getLatLng()));
        }
        status.textContent = 'Đã chọn vị trí. Bạn có thể kéo ghim hoặc nhấn vị trí khác để điều chỉnh.';
        status.classList.add('is-selected');
    }
    if (hasPosition) choose({lat, lng});
    else status.textContent = 'Chưa chọn vị trí. Nhấn lên bản đồ hoặc chọn tâm bản đồ để đặt ghim.';
    chooseCenter.hidden = false;
    chooseCenter.addEventListener('click', () => choose(map.getCenter()));
    const proposalLocate = document.getElementById('proposal-locate');
    proposalLocate?.addEventListener('click', () => {
        proposalLocate.disabled = true;
        status.textContent = 'Đang tìm vị trí…';
        map.locate({setView: false, enableHighAccuracy: true, timeout: 15000, maximumAge: 30000});
    });
    if (proposalLocate) {
        map.on('locationfound', event => {
            proposalLocate.disabled = false;
            choose(event.latlng);
            map.setView(event.latlng, 17);
        });
        map.on('locationerror', () => {
            proposalLocate.disabled = false;
            status.textContent = 'Không lấy được vị trí. Bạn có thể chạm bản đồ để đặt ghim.';
        });
    }
    map.on('click', event => choose(event.latlng));
    requestAnimationFrame(() => map.invalidateSize());
}
