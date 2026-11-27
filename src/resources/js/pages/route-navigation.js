import L from 'leaflet';
import {requestJson} from '../api/http.js';

function distanceText(meters) {
    return `${(meters / 1000).toLocaleString('vi-VN', {maximumFractionDigits: 2})} km`;
}

const validPoint = point => Array.isArray(point) && point.length === 2 && point.every(Number.isFinite)
    && Math.abs(point[0]) <= 180 && Math.abs(point[1]) <= 90;

const validRoute = data => data && data.profile === 'motor_scooter' && Number.isFinite(data.distance) && data.distance >= 0
    && Number.isFinite(data.duration) && data.duration >= 0 && data.geometry?.type === 'LineString'
    && Array.isArray(data.geometry.coordinates) && data.geometry.coordinates.length >= 2
    && data.geometry.coordinates.every(validPoint) && Array.isArray(data.steps)
    && data.steps.every(step => typeof step.name === 'string' && typeof step.type === 'string'
        && typeof step.modifier === 'string' && Number.isFinite(step.distance) && step.distance >= 0 && validPoint(step.location));

export function createRouteNavigation(map, getPadding, onViewMap) {
    const get = id => document.getElementById(id);
    const layer = L.featureGroup().addTo(map);
    let points = {};
    let key = '';
    let route;
    let routes = [];
    let selectedIndex = 0;
    let controller;
    let timer;
    let sequence = 0;
    function reset() {
        layer.clearLayers();
        route = null;
        routes = [];
        selectedIndex = 0;
        get('route-retry').hidden = true;
    }
    function fit() {
        if (layer.getLayers().length) map.fitBounds(layer.getBounds(), {...getPadding(), maxZoom: 17, animate: false});
    }
    function selectRoute(index, fitMap = true) {
        if (!routes[index]) return;
        selectedIndex = index;
        route = routes[index];
        layer.clearLayers();
        routes.forEach((data, candidate) => {
            if (candidate === selectedIndex) return;
            L.geoJSON(data.geometry, {interactive: false, style: {color: '#fff', weight: 8, opacity: 0.85}}).addTo(layer);
            const selectable = focusable => (_feature, path) => {
                    const label = document.createElement('span');
                    label.textContent = `Chọn tuyến ${candidate + 1}: ${distanceText(data.distance)}`;
                    path.bindTooltip(label, {sticky: true});
                    path.on('click', () => selectRoute(candidate, false));
                    path.on('add', () => {
                        const element = path.getElement();
                        if (!focusable) { element.setAttribute('aria-hidden', 'true'); return; }
                        element.setAttribute('tabindex', '0');
                        element.setAttribute('role', 'button');
                        element.setAttribute('aria-label', label.textContent);
                        L.DomEvent.on(element, 'keydown', event => {
                            if (event.key !== 'Enter' && event.key !== ' ') return;
                            L.DomEvent.stop(event);
                            selectRoute(candidate, false);
                        });
                    });
                };
            L.geoJSON(data.geometry, {
                bubblingMouseEvents: false,
                style: {className: 'cp-route-alternative-hit', color: '#738ca8', weight: 18, opacity: 0},
                onEachFeature: selectable(false),
            }).addTo(layer);
            const alternative = L.geoJSON(data.geometry, {
                bubblingMouseEvents: false,
                style: {className: 'cp-route-alternative', color: '#738ca8', weight: 5, opacity: 0.95, dashArray: '9 9', lineCap: 'round'},
                onEachFeature: selectable(true),
            });
            alternative.addTo(layer);
        });
        L.geoJSON(route.geometry, {interactive: false, style: {color: '#fff', weight: 9, opacity: 0.9}}).addTo(layer);
        const routeLine = L.geoJSON(route.geometry, {interactive: false, style: {className: 'cp-route-line', color: '#2674e8', weight: 5, opacity: 0.95}}).addTo(layer);
        const distanceLabel = document.createElement('span');
        distanceLabel.textContent = distanceText(route.distance);
        L.marker(routeLine.getLayers()[0].getCenter(), {
            interactive: false,
            keyboard: false,
            icon: L.divIcon({className: 'cp-route-distance-label', html: distanceLabel, iconSize: null}),
        }).addTo(layer);
        get('route-message').textContent = '';
        get('route-panel').hidden = true;
        if (fitMap) fit();
    }
    async function load(request) {
        controller = new AbortController();
        const params = new URLSearchParams({from_lat: points.origin[0], from_lng: points.origin[1], to_lat: points.destination[0], to_lng: points.destination[1]});
        try {
            const payload = await requestJson('/api/map/route?' + params, {signal: controller.signal, timeout: 28000});
            if (request !== sequence) return;
            const data = payload?.data;
            if (!validRoute(data)) {
                throw new Error('Dữ liệu tuyến đường chưa hợp lệ.');
            }
            const alternatives = Array.isArray(data.alternatives) ? data.alternatives : [];
            routes = [data, ...alternatives.filter(candidate => validRoute(candidate)
                && JSON.stringify(candidate.geometry.coordinates) !== JSON.stringify(data.geometry.coordinates)).slice(0, 1)];

            selectRoute(0);
        } catch (error) {
            if (request !== sequence || error.name === 'AbortError') return;
            reset();
            get('route-message').textContent = error.status === 404
                ? 'Chưa tìm được tuyến đường xe máy. Hãy chọn điểm gần đường hoặc lối vào hẻm.'
                : 'Chưa tải được đường đi. Kiểm tra kết nối rồi thử lại.';
            get('route-retry').hidden = false;
        }
    }
    function sync(next, force = false) {
        points = {origin: next.origin?.slice(), destination: next.destination?.slice()};
        const nextKey = JSON.stringify(points);
        if (!force && nextKey === key && (route || timer || controller)) return;
        key = nextKey;
        sequence++;
        controller?.abort();
        controller = null;
        clearTimeout(timer);
        timer = null;
        reset();
        get('route-panel').hidden = !points.origin && !points.destination;
        if (!points.origin || !points.destination) {
            get('route-message').textContent = !points.origin ? 'Chọn điểm đi hoặc nhấn Enter ở ô “Vị trí của bạn” để lấy vị trí hiện tại.' : 'Chọn điểm đến để tìm đường.';
            return;
        }
        get('route-message').textContent = 'Đang tìm đường đi…';
        const request = sequence;
        timer = setTimeout(() => { timer = null; load(request); }, 450);
    }
    function pause() {
        clearTimeout(timer);
        timer = null;
        controller?.abort();
        controller = null;
        sequence++;
    }
    get('route-retry').addEventListener('click', () => sync(points, true));
    return {sync, pause, hasRoute: () => Boolean(route)};
}
