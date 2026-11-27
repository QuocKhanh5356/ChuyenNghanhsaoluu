import L from 'leaflet';
import {fetchCategories} from '../api/categories.js';
import {fetchPlace, fetchPlaces} from '../api/places.js';
import {requestJson} from '../api/http.js';
import {createCategorySymbol} from './category-icons.js';
import areaOutline from '../data/tra-vinh-area-outline.json';
import {initDirections} from './directions.js';
import {addMapRotationControl} from './map-rotation.js';
import {addWorkAreaControl} from './work-area.js';
import {createNavigationMarker} from './navigation-markers.js';
import {initServiceMenu} from './service-menu.js';
import {initCommunityPanels} from './community-panels.js';
import {initDetailProfile} from './detail-profile.js';
import {renderPlaceRating} from './verified-details.js';

export function initExplorePage() {
    const get = id => document.getElementById(id);
    if (!get('map')) return;
    const form = get('place-search-form');
    const select = get('place-category');
    const list = get('place-list');
    const detailElement = get('place-modal');
    const detailProfile = initDetailProfile();
    const shell = document.querySelector('.cp-map-app');
    const sidebar = get('map-sidebar');
    const community = initCommunityPanels({onPlace: id => showDetails(id), onLocate: data => {
        focusPoint([Number(data.lat), Number(data.lng)]);
    }});
    const personalPanel = get('personal-panel');
    const personalTitle = get('sidebar-title').textContent.trim();
    const services = initServiceMenu();
    let returnToPersonal = Boolean(personalPanel);
    let directions;
    let detailFromServices = false;
    let detailFromCommunity = false;
    let requestedDetailId = null;
    function openSidebar() {
        shell.classList.remove('directions-tucked');
        shell.classList.remove('panel-collapsed');
        sidebar.inert = false;
        get('open-results').setAttribute('aria-expanded', 'true');
    }
    function closeSidebar(restoreFocus = true) {
        shell.classList.add('panel-collapsed');
        sidebar.inert = true;
        get('open-results').setAttribute('aria-expanded', 'false');
        if (restoreFocus) get('place-query').focus();
    }
    function showListPanel(openExplore = true) {
        directions?.hide();
        const activeSection = returnToPersonal ? document.body.dataset.page : 'home';
        if (!shell.classList.contains('services-open') && !shell.classList.contains('community-open')) {
            document.querySelectorAll('[data-map-nav]').forEach(link => {
                const active = link.dataset.mapNav === activeSection;
                link.classList.toggle('is-active', active);
                if (active) link.setAttribute('aria-current', 'page'); else link.removeAttribute('aria-current');
            });
        }
        detailElement.hidden = true;
        if (personalPanel) personalPanel.hidden = !returnToPersonal;
        get('sidebar-title').textContent = returnToPersonal ? personalTitle : 'Khám phá Trà Vinh';
        if (!returnToPersonal && openExplore) directions?.show({focus: false});
    }
    const modal = {
        show() {
            if (!detailFromServices) services.close(false);
            if (!detailFromCommunity) community.close();
            directions?.hide();
            openSidebar();
            const wasBesideList = shell.classList.contains('community-detail-open');
            shell.classList.toggle('community-detail-open', detailFromCommunity || detailFromServices);
            if (personalPanel) personalPanel.hidden = true;
            detailElement.hidden = false;
            get('sidebar-title').textContent = 'Thông tin địa điểm';
            sidebar.scrollTop = 0;
            if (detailFromCommunity || detailFromServices) {
                get('close-sidebar').textContent = '×';
                get('close-sidebar').setAttribute('aria-label', 'Đóng chi tiết địa điểm');
                get('close-sidebar').focus();
                if (!wasBesideList && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    sidebar.animate([{transform: 'translateX(-40px)', opacity: 0}, {transform: 'translateX(0)', opacity: 1}],
                        {duration: 260, easing: 'cubic-bezier(.2,.8,.2,1)'});
                }
            } else detailElement.querySelector('[data-close-detail]').focus();
        },
        hide(openExplore = true) {
            requestedDetailId = null;
            if (shell.classList.contains('community-pair-tucked')) shell.classList.remove('drawer-tucked');
            shell.classList.remove('community-pair-tucked');
            shell.classList.remove('community-detail-open');
            get('close-sidebar').textContent = '‹';
            get('close-sidebar').setAttribute('aria-label', 'Thu gọn bảng thông tin');
            detailSequence++;
            detailController?.abort();
            detailId = null;
            showListPanel(openExplore);
        },
    };
    function closeDetail() {
        if (detailFromCommunity) {
            modal.hide(false);
            closeSidebar(false);
            community.open(undefined, false);
        } else if (detailFromServices) {
            modal.hide(false);
            closeSidebar(false);
            services.open(false);
        } else modal.hide();
    }
    function mapPadding() {
        const onPhone = matchMedia('(max-width: 760px)').matches;
        const serviceVisible = !get('services-panel').hidden || community.visible();
        const opened = serviceVisible || !shell.classList.contains('panel-collapsed');
        const panel = shell.classList.contains('community-detail-open') ? sidebar : community.visible() ? get('community-panel') : serviceVisible ? get('services-panel') : sidebar;
        const topPadding = onPhone && shell.classList.contains('directions-open') && !shell.classList.contains('directions-map-only')
            ? sidebar.offsetTop + sidebar.offsetHeight + 16 : onPhone ? 135 : 100;
        return {paddingTopLeft: [!onPhone && opened ? Math.min(panel.offsetLeft + panel.offsetWidth + 29, get('map').clientWidth - 120) : 35, topPadding],
            paddingBottomRight: [65, onPhone && opened && !serviceVisible && !shell.classList.contains('directions-open') ? sidebar.offsetHeight + 25 : 85]};
    }
    function focusPoint(latlng, zoom = 16) {
        map.fitBounds(L.latLngBounds(latlng, latlng), {...mapPadding(), maxZoom: zoom, animate: false});
    }
    const phoneMap = matchMedia('(max-width: 760px)').matches;
    const map = L.map(get('map'), {
        zoomControl: false, zoomSnap: phoneMap ? 1 : 0.25, rotate: true, bearing: 0,
        zoomAnimation: !phoneMap, fadeAnimation: !phoneMap,
        rotateControl: false, touchRotate: true, touchPitch: false, pitchDrag: false,
    }).setView([9.934, 106.345], 14);
    directions = initDirections(map, openSidebar, query => {
        get('place-query').value = query;
        select.value = '';
        search();
    }, mapPadding, () => { directions.hide(); closeSidebar(); });
    addMapRotationControl(map);
    const workArea = document.body.dataset.canManage === 'true' ? addWorkAreaControl(map) : null;
    // Keep all buttons in Leaflet's layout so attribution and zoom cannot overlap them.
    const actions = new L.Control({position: 'bottomright'});
    actions.onAdd = () => {
        const container = L.DomUtil.create('div', 'leaflet-bar cp-map-actions');
        container.append(get('locate-me'));
        L.DomEvent.disableClickPropagation(container);
        L.DomEvent.disableScrollPropagation(container);
        return container;
    };
    actions.addTo(map);
    const locationLayer = L.layerGroup().addTo(map);
    const locateButton = get('locate-me');
    const locationStatus = get('location-status');
    function locationMessage(message) {
        locationStatus.textContent = message;
        locationStatus.hidden = false;
        locateButton.disabled = false;
        locateButton.removeAttribute('aria-busy');
    }
    map.on('locationfound', event => {
        locationLayer.clearLayers();
        const accuracy = Math.max(0, event.accuracy);
        const circle = L.circle(event.latlng, {radius: Math.max(accuracy, 10), color: '#2879df', weight: 1,
            fillColor: '#4285f4', fillOpacity: 0.12, interactive: false}).addTo(locationLayer);
        const message = 'Vị trí của bạn';
        const label = document.createElement('span');
        label.textContent = message;
        createNavigationMarker(event.latlng, 'origin', message, true).addTo(locationLayer).bindPopup(label);
        map.fitBounds(circle.getBounds(), {...mapPadding(), maxZoom: 16, animate: false});
        locationMessage(message);
        locationStatus.hidden = true;
    });
    map.on('locationerror', event => {
        locationMessage(event.code === 1
            ? 'Bạn chưa cho phép truy cập vị trí. Hãy bật quyền Vị trí cho trang web rồi thử lại.'
            : event.code === 3 ? 'Lấy vị trí quá lâu. Vui lòng thử lại.'
                : 'Chưa xác định được vị trí. Hãy bật dịch vụ định vị trên thiết bị rồi thử lại.');
    });
    locateButton.addEventListener('click', () => {
        if (!window.isSecureContext || !navigator.geolocation) {
            locationMessage('Định vị cần trình duyệt hỗ trợ và kết nối HTTPS hoặc localhost.');
            return;
        }
        locateButton.disabled = true;
        locateButton.setAttribute('aria-busy', 'true');
        locationStatus.textContent = 'Đang tìm vị trí của bạn…';
        locationStatus.hidden = false;
        map.locate({setView: false, enableHighAccuracy: true, timeout: 15000, maximumAge: 30000});
    });
    const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        updateWhenIdle: false,
        keepBuffer: 3,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    });
    let tileFailures = 0;
    let tileRetryCount = 0;
    let tileRetryTimer;
    tiles.on('loading', () => { tileFailures = 0; });
    tiles.on('tileerror', () => { tileFailures++; get('map-warning').hidden = false; });
    tiles.on('load', () => {
        get('retry-map').disabled = false;
        clearTimeout(tileRetryTimer);
        if (!tileFailures) {
            tileRetryCount = 0;
            get('map-warning').hidden = true;
        } else if (tileRetryCount < 2) {
            tileRetryCount++;
            tileRetryTimer = setTimeout(() => {
                if (document.visibilityState === 'visible' && navigator.onLine) tiles.redraw();
            }, tileRetryCount * 1500);
        }
    });
    tiles.addTo(map);
    const cityBounds = L.geoJSON(areaOutline).getBounds();
    function fitCity() {
        map.fitBounds(workArea?.getAreaBounds() ?? cityBounds, {...mapPadding(), maxZoom: 17, animate: false});
    }
    fitCity();
    const layer = L.layerGroup().addTo(map);
    const markers = new Map();
    let previewedId = null;
    function previewPlace(id) {
        if (previewedId !== null && previewedId !== id) {
            const previous = markers.get(previewedId);
            previous?.closeTooltip();
            previous?.setZIndexOffset(0);
            previous?.getElement()?.classList.remove('is-previewed');
        }
        previewedId = id;
        const marker = markers.get(id);
        if (!marker) return;
        marker.setZIndexOffset(1000);
        marker.getElement()?.classList.add('is-previewed');
        marker.openTooltip();
        if (!matchMedia('(max-width: 760px)').matches) map.panInside(marker.getLatLng(), {...mapPadding(), animate: true});
    }
    function clearPreview(id) {
        if (previewedId !== id) return;
        const marker = markers.get(id);
        marker?.closeTooltip();
        marker?.setZIndexOffset(0);
        marker?.getElement()?.classList.remove('is-previewed');
        previewedId = null;
    }
    let categories = [];
    let places = [];
    let applied = {q: '', category: '', region: 'all'};
    let meta = {current_page: 1, last_page: 1, total: 0};
    let busy = false;
    let listSequence = 0;
    let listController;
    let detailSequence = 0;
    let detailController;
    let detailId = null;
    let detailPlace = null;
    let selectedId = null;

    const mobile = matchMedia('(max-width: 760px)');
    if (shell.classList.contains('panel-collapsed')) sidebar.inert = true;
    get('open-results').setAttribute('aria-expanded', String(!shell.classList.contains('panel-collapsed')));
    get('open-results').addEventListener('click', () => {
        if (shell.classList.contains('directions-map-only')) {
            directions.show({focus: false});
            return;
        }
        sidebar.getAnimations().forEach(animation => animation.cancel());
        const wasOpen = shell.classList.contains('directions-open');
        if (wasOpen) directions.reset();
        if (wasOpen) returnToPersonal = Boolean(personalPanel);
        modal.hide(false);
        if (!wasOpen) {
            directions.show();
            if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
                sidebar.animate([
                    {transform: 'translateX(-100%)', opacity: 0},
                    {transform: 'translateX(0)', opacity: 1},
                ], {duration: 280, easing: 'cubic-bezier(.2,.8,.2,1)'});
            }
        }
        else if (!personalPanel) closeSidebar();
    });
    get('close-sidebar').addEventListener('click', () => {
        if (shell.classList.contains('community-detail-open')) closeDetail(); else closeSidebar();
    });
    get('close-community').addEventListener('click', () => {
        if (!shell.classList.contains('community-detail-open')) return;
        modal.hide(false);
        closeSidebar(false);
    });
    function closeServiceDetail() {
        if (!shell.classList.contains('community-detail-open') || !detailFromServices || !get('services-panel').hidden) return;
        modal.hide(false);
        closeSidebar(false);
    }
    get('close-services').addEventListener('click', closeServiceDetail);
    get('open-services').addEventListener('click', closeServiceDetail);
    const edgeToggle = get('toggle-directions-panel');
    let tuckedPanel = null;
    edgeToggle.hidden = false;
    shell.addEventListener('map-drawer-open', event => {
        shell.classList.remove('directions-tucked', 'drawer-tucked');
        tuckedPanel = null;
        modal.hide(false);
        closeSidebar(false);
        if (event.detail === 'services') {
            community.close();
            document.querySelector('[data-map-nav="home"]').classList.remove('is-active');
            document.querySelector('[data-map-nav="home"]').removeAttribute('aria-current');
        }
        if (event.detail === 'community') services.close(false);
        edgeToggle.setAttribute('aria-expanded', 'true');
        edgeToggle.setAttribute('aria-label', 'Tạm thu bảng');
    });
    document.querySelector('[data-map-nav="home"]').addEventListener('click', event => {
        event.preventDefault();
        services.close(false); community.close();
        shell.classList.remove('drawer-tucked', 'directions-tucked');
        tuckedPanel = null;
        modal.hide(false); closeSidebar(false);
        document.querySelector('[data-map-nav="home"]').classList.add('is-active');
        document.querySelector('[data-map-nav="home"]').setAttribute('aria-current', 'page');
    });
    edgeToggle.addEventListener('click', () => {
        if (shell.classList.contains('community-pair-tucked')) {
            shell.classList.remove('community-pair-tucked', 'drawer-tucked');
            if (detailFromServices) services.resume(); else community.resume();
            openSidebar();
            edgeToggle.setAttribute('aria-label', 'Tạm thu danh sách và chi tiết');
            edgeToggle.setAttribute('aria-expanded', 'true');
            return;
        }
        if (shell.classList.contains('community-detail-open')) {
            if (detailFromServices) services.close(false); else community.close();
            closeSidebar(false);
            shell.classList.add('community-pair-tucked', 'drawer-tucked');
            edgeToggle.setAttribute('aria-label', 'Mở lại danh sách và chi tiết');
            edgeToggle.setAttribute('aria-expanded', 'false');
            return;
        }
        if (tuckedPanel === 'services' || tuckedPanel === 'community') {
            const target = tuckedPanel;
            shell.classList.remove('drawer-tucked');
            if (target === 'services') services.open(false); else community.open(undefined, false);
            return;
        }
        if (!get('services-panel').hidden || community.visible()) {
            tuckedPanel = community.visible() ? 'community' : 'services';
            if (tuckedPanel === 'community') community.close(); else services.close(false);
            directions.hide();
            closeSidebar(false);
            shell.classList.add('drawer-tucked');
            edgeToggle.setAttribute('aria-label', 'Mở lại bảng');
            edgeToggle.setAttribute('aria-expanded', 'false');
            return;
        }
        if (shell.classList.contains('directions-tucked')) {
            directions.show({focus: false});
            edgeToggle.setAttribute('aria-label', 'Tạm thu bảng chỉ đường');
            edgeToggle.setAttribute('aria-expanded', 'true');
        } else {
            directions.hide();
            closeSidebar(false);
            shell.classList.add('directions-tucked');
            edgeToggle.setAttribute('aria-label', 'Mở lại bảng chỉ đường');
            edgeToggle.setAttribute('aria-expanded', 'false');
        }
    });
    detailElement.querySelectorAll('[data-close-detail]').forEach(button => button.addEventListener('click', () => {
        closeDetail();
        if (!detailFromCommunity) get(detailFromServices ? 'open-services' : 'open-results').focus();
    }));
    get('sheet-size').addEventListener('click', () => {
        const expanded = shell.classList.toggle('sheet-expanded');
        get('sheet-size').setAttribute('aria-expanded', String(expanded));
    });
    let touchStart;
    get('sheet-size').addEventListener('touchstart', event => { touchStart = event.touches[0].clientY; }, {passive: true});
    get('sheet-size').addEventListener('touchend', event => {
        const delta = event.changedTouches[0].clientY - touchStart;
        if (Math.abs(delta) < 35) return;
        shell.classList.toggle('sheet-expanded', delta < 0);
        get('sheet-size').setAttribute('aria-expanded', String(delta < 0));
    }, {passive: true});
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || document.querySelector('.offcanvas.show, .modal.show')) return;
        if (shell.classList.contains('directions-open')) {
            returnToPersonal = Boolean(personalPanel);
            modal.hide(false);
            if (!personalPanel) closeSidebar();
            return;
        }
        if (!detailElement.hidden) closeDetail(); else if (!shell.classList.contains('panel-collapsed')) closeSidebar();
    });
    const refreshMapSize = () => requestAnimationFrame(() => {
        if (document.visibilityState !== 'visible') return;
        map.invalidateSize({pan: false, debounceMoveend: true});
    });
    new ResizeObserver(refreshMapSize).observe(get('map'));
    window.visualViewport?.addEventListener('resize', refreshMapSize);
    window.addEventListener('pageshow', refreshMapSize);
    document.addEventListener('visibilitychange', refreshMapSize);
    window.addEventListener('online', () => {
        refreshMapSize();
        if (tileFailures) tiles.redraw();
    });


    function element(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function setMapVisible(visible) {
        if (!visible) openSidebar();
        map.invalidateSize();
    }


    function selectPlace(id, focusMap = true) {
        const place = places.find(item => item.id === id);
        if (!place) return;
        if (shell.classList.contains('directions-open')) directions.chooseDestination(place);
        selectedId = id;
        list.querySelectorAll('.cp-place-card').forEach(card => card.classList.toggle('is-selected', Number(card.dataset.id) === id));
        if (focusMap) {
            setMapVisible(true);
            requestAnimationFrame(() => {
                map.invalidateSize();
                focusPoint([place.latitude, place.longitude]);

                get('map-panel').scrollIntoView({behavior: 'smooth', block: 'nearest'});
            });
        }
    }

    function clearPlaces() {
        previewedId = null;
        places = [];
        selectedId = null;
        list.replaceChildren();
        layer.clearLayers();
        markers.clear();
        fitCity();
    }

    function renderPlaces() {
        previewedId = null;
        list.replaceChildren();
        layer.clearLayers();
        markers.clear();
        for (const place of places) {
            const card = element('article', 'cp-place-card');
            card.dataset.id = String(place.id);
            card.addEventListener('mouseenter', () => previewPlace(place.id));
            card.addEventListener('mouseleave', () => { if (!card.contains(document.activeElement)) clearPreview(place.id); });
            card.addEventListener('focusin', () => previewPlace(place.id));
            card.addEventListener('focusout', event => { if (!card.contains(event.relatedTarget) && !card.matches(':hover')) clearPreview(place.id); });
            const summary = element('div', 'cp-place-summary');
            const title = element('span', 'cp-place-name', place.name);
            const rating = element('span', 'cp-result-rating');
            renderPlaceRating(rating, place);
            summary.append(title, element('span', 'cp-result-category', place.category.name), rating);
            const open = element('button', 'cp-result-open');
            open.type = 'button';
            open.setAttribute('aria-label', `Xem ${place.name}`);
            const thumbnail = element('span', 'cp-result-thumbnail');
            const fallback = element('span', 'cp-result-photo-empty', 'Chưa có ảnh');
            fallback.setAttribute('aria-hidden', 'true');
            thumbnail.append(fallback);
            if (typeof place.thumbnail === 'string' && /^\/place-images\/\d+$/.test(place.thumbnail)) {
                const photo = document.createElement('img');
                photo.src = place.thumbnail; photo.alt = place.name; photo.loading = 'lazy';
                photo.addEventListener('error', () => photo.remove(), {once: true});
                thumbnail.append(photo);
            }
            open.append(thumbnail, summary);
            open.addEventListener('click', () => showDetails(place.id));
            card.addEventListener('click', event => { if (event.target === card) showDetails(place.id); });
            card.addEventListener('dblclick', event => event.stopPropagation());
            card.append(open);
            list.append(card);

            const icon = L.divIcon({className: 'cp-map-pin', html: createCategorySymbol(place.category),
                iconSize: [32, 32], iconAnchor: [16, 16], popupAnchor: [0, -18]});
            const marker = L.marker([place.latitude, place.longitude], {
                icon, title: `${place.category.name}: ${place.name}`, alt: `${place.category.name}: ${place.name}`,
            }).addTo(layer);
            const markerLabel = element('span', '', place.name);
            marker.bindTooltip(markerLabel, {direction: 'top', offset: [0, -18], className: 'cp-place-tooltip', opacity: 1});
            marker.getElement().dataset.placeId = String(place.id);
            marker.on('mouseover', () => previewPlace(place.id));
            marker.on('mouseout', () => clearPreview(place.id));

            marker.on('click', () => {
                selectPlace(place.id, false);
                showDetails(place.id);
                list.querySelector('[data-id="' + place.id + '"]')?.scrollIntoView({behavior: 'smooth', block: 'nearest'});
            });
            markers.set(place.id, marker);
        }
    }

    function updatePagination() {
        get('places-pagination').hidden = meta.total === 0;
        get('page-label').textContent = 'Trang ' + meta.current_page + ' / ' + meta.last_page;
        get('previous-page').disabled = busy || meta.current_page <= 1;
        get('next-page').disabled = busy || meta.current_page >= meta.last_page;
    }

    function describeFilters() {
        get('category-chips').querySelectorAll('button').forEach(button => {
            const selected = button.dataset.category === applied.category;
            button.setAttribute('aria-pressed', String(selected));
            button.hidden = Boolean(applied.category) && !selected;
            button.querySelector('.cp-category-clear').hidden = !selected;
            button.title = selected ? 'Bỏ lọc để xem tất cả dịch vụ' : 'Chọn dịch vụ';
        });
        const description = [];
        if (applied.q) description.push('Từ khóa: ' + applied.q);
        if (applied.category) description.push('Loại: ' + (categories.find(item => item.slug === applied.category)?.name ?? applied.category));
        get('active-filters').textContent = description.length ? description.join(' · ') : 'Hãy chọn loại tiện ích để xem địa điểm.';
    }

    async function loadPlaces(page = 1, filters = applied) {
        const sequence = ++listSequence;
        listController?.abort();
        listController = new AbortController();
        applied = {...filters};
        busy = true;
        clearPlaces();
        get('place-results-body').setAttribute('aria-busy', 'true');
        get('places-loading').hidden = false;
        get('places-error').hidden = true;
        get('empty-state').hidden = true;
        get('places-pagination').hidden = true;
        get('place-results-body').closest('.cp-results').hidden = !applied.category && !applied.q;
        get('result-count').textContent = 'Đang tải địa điểm…';
        get('list-note').textContent = 'Đang tải';
        describeFilters();
        if (!applied.category && !applied.q) {
            meta = {current_page: 1, last_page: 1, total: 0};
            busy = false;
            get('place-results-body').setAttribute('aria-busy', 'false');
            get('places-loading').hidden = true;
            get('result-count').textContent = '0 địa điểm';
            get('list-note').textContent = 'Chưa có địa điểm hiển thị';
            updatePagination();
            return;
        }
        try {
            const result = await fetchPlaces({...applied, page}, {signal: listController.signal});
            if (sequence !== listSequence) return;
            places = result.data;
            meta = result.meta;
            renderPlaces();
            get('empty-state').hidden = places.length > 0;
            get('result-count').textContent = places.length
                ? meta.total + ' địa điểm'
                : '0 địa điểm';
            get('list-note').textContent = 'Dữ liệu từ hệ thống';
        } catch (error) {
            if (sequence !== listSequence || error.name === 'AbortError') return;
            meta = {current_page: page, last_page: page, total: 0};
            get('places-error-message').textContent = error.message || 'Không tải được địa điểm. Vui lòng thử lại.';
            get('places-error').hidden = false;
            get('result-count').textContent = 'Chưa tải được địa điểm.';
            get('list-note').textContent = 'Kết nối bị gián đoạn';
        } finally {
            if (sequence === listSequence) {
                busy = false;
                get('place-results-body').setAttribute('aria-busy', 'false');
                get('places-loading').hidden = true;
                updatePagination();
            }
        }
    }

    async function showDetails(id) {
        if (!detailElement.hidden && requestedDetailId === id && get('detail-error').hidden) return;
        requestedDetailId = id;
        if (detailElement.hidden) {
            detailFromServices = !get('services-panel').hidden;
            detailFromCommunity = community.visible();
        }
        const sequence = ++detailSequence;
        detailController?.abort();
        detailController = new AbortController();
        detailId = null;
        detailPlace = null;
        detailProfile.reset();
        if (get('detail-save-form')) get('detail-save-form').hidden = true;
        get('detail-name').textContent = 'Đang tải thông tin…';
        get('detail-address').textContent = '';
        get('detail-images').replaceChildren();
        get('detail-error').hidden = true;
        get('detail-loading').hidden = false;
        get('detail-retry').onclick = () => showDetails(id);
        modal.show();
        try {
            const place = await fetchPlace(id, {signal: detailController.signal});
            if (sequence !== detailSequence) return;
            detailId = id;
            detailPlace = place;
            if (get('detail-save-form')) {
                get('detail-save-form').action = get('detail-save-form').dataset.url.replace('__PLACE__', String(id));
                get('detail-save-form').hidden = false;
            }
            get('detail-name').textContent = place.name;
            get('detail-address').textContent = place.address;
            detailProfile.render(place);
            place.images.forEach((image, index) => {
                const link = document.createElement('a'); link.href = image.url; link.target = '_blank'; link.rel = 'noopener';
                const photo = document.createElement('img'); photo.src = image.url; photo.alt = `Ảnh địa điểm ${place.name} — ${index + 1}`; photo.loading = 'lazy';
                link.append(photo); get('detail-images').append(link);
            });
            focusPoint([place.latitude, place.longitude]);
        } catch (error) {
            if (sequence !== detailSequence || error.name === 'AbortError') return;
            get('detail-name').textContent = 'Chưa tải được thông tin';
            get('detail-error-message').textContent = error.message || 'Kết nối bị gián đoạn. Vui lòng thử lại.';
            get('detail-error').hidden = false;
        } finally {
            if (sequence === detailSequence) get('detail-loading').hidden = true;
        }
    }

    async function loadCategories() {
        select.disabled = true;
        get('retry-categories').hidden = true;
        get('category-source').hidden = false;
        get('category-source').textContent = 'Đang tải danh mục…';
        try {
            categories = await fetchCategories();
            const preferredOrder = [
                'khach-san', 'atm', 'dich-vu-cong-cong', 'rua-xe-o-to',
                'tram-sac', 'tram-xang', 'benh-vien', 'diem-uong-nuoc', 'nha-thuoc',
            ];
            const priority = slug => {
                const index = preferredOrder.indexOf(slug);
                return index < 0 ? preferredOrder.length : index;
            };
            categories.sort((left, right) => priority(left.slug) - priority(right.slug));
            const selected = select.value;
            select.replaceChildren(new Option('Trống', ''));
            get('category-chips').replaceChildren();
            categories.forEach(category => {
                select.add(new Option(category.name, category.slug));
                const button = element('button', 'cp-category-chip');
                button.type = 'button';
                button.dataset.category = category.slug;
                button.setAttribute('aria-pressed', 'false');
                button.append(createCategorySymbol(category), document.createTextNode(category.name));
                const clear = element('span', 'cp-category-clear', '×');
                clear.hidden = true;
                clear.setAttribute('aria-hidden', 'true');
                button.append(clear);
                button.addEventListener('click', () => {
                    select.value = select.value === category.slug ? '' : category.slug;
                    search();
                });
                get('category-chips').append(button);
            });
            if (categories.some(category => category.slug === selected)) select.value = selected;
            select.disabled = false;
            get('category-source').textContent = 'Danh mục đã tải từ hệ thống.';
            get('category-source').hidden = true;
            describeFilters();
        } catch (error) {
            get('category-source').textContent = error.message || 'Không tải được danh mục. Vui lòng thử tải lại để chọn loại tiện ích.';
            get('retry-categories').hidden = false;
        }
    }

    function search() {
        personalLayer.clearLayers();
        returnToPersonal = false;
        modal.hide(false);
        closeSidebar(false);
        services.open(false);
        loadPlaces(1, {q: get('place-query').value.trim(), category: select.value, region: 'all'});
    }
    function resetFilters() {
        form.reset();
        select.value = '';
        search();
    }

    form.addEventListener('submit', event => { event.preventDefault(); search(); });
    select.addEventListener('change', search);
    get('empty-reset').addEventListener('click', resetFilters);
    get('retry-places').addEventListener('click', () => loadPlaces(meta.current_page));
    get('retry-categories').addEventListener('click', loadCategories);
    get('previous-page').addEventListener('click', () => { if (!busy && meta.current_page > 1) loadPlaces(meta.current_page - 1); });
    get('next-page').addEventListener('click', () => { if (!busy && meta.current_page < meta.last_page) loadPlaces(meta.current_page + 1); });
    get('show-map').addEventListener('click', () => setMapVisible(true));
    get('show-list').addEventListener('click', () => setMapVisible(false));
    get('retry-map').addEventListener('click', () => { get('retry-map').disabled = true; tiles.redraw(); });
    get('detail-directions').addEventListener('click', () => {
        const place = detailPlace;
        if (!place) return;
        modal.hide(false);
        services.close(false); community.close();
        directions.show({focus: false});
        directions.chooseDestination(place);
        focusPoint([place.latitude, place.longitude]);
    });
    loadCategories();
    loadPlaces();
    const personalLayer = L.featureGroup().addTo(map);
    document.querySelectorAll('[data-map-place]').forEach(card => {
        const coords = [Number(card.dataset.lat), Number(card.dataset.lng)];
        if (!coords.every(Number.isFinite)) return;
        const slot = card.querySelector('[data-saved-category]');
        const category = {slug: slot?.dataset.savedCategory ?? 'other', name: slot?.dataset.categoryName ?? 'Địa điểm'};
        const icon = L.divIcon({className: 'cp-map-pin', html: createCategorySymbol(category), iconSize: [32, 32], iconAnchor: [16, 16]});
        L.marker(coords, {icon, title: card.dataset.name, alt: card.dataset.name}).addTo(personalLayer).on('click', () => showDetails(Number(card.dataset.mapPlace)));
    });
    if (personalLayer.getLayers().length) map.fitBounds(personalLayer.getBounds(), {...mapPadding(), maxZoom: 15});
    const linkedPlace = new URLSearchParams(window.location.search).get('place');
    if (/^[1-9]\d*$/.test(linkedPlace ?? '') && Number.isSafeInteger(Number(linkedPlace))) {
        showDetails(Number(linkedPlace));
    }
}
