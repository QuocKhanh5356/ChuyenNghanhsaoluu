import L from 'leaflet';
import 'leaflet-rotate';

export function addMapRotationControl(map) {
    const control = new L.Control({position: 'bottomright'});
    control.onAdd = () => {
        const panel = L.DomUtil.create('div', 'cp-map-rotation');
        panel.setAttribute('role', 'group');
        panel.setAttribute('aria-label', 'Xoay bản đồ');
        panel.innerHTML = `
            <div class="cp-rotation-arrows">
                <button type="button" id="map-rotate-left" aria-label="Xoay bản đồ sang trái 30 độ" title="Xoay trái 30°"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5.1 7.9A8 8 0 1 1 4 13"/><path class="cp-rotate-head" d="m3 3-.5 7 7-1.5Z"/></svg></button>
                <button type="button" id="map-rotate-right" aria-label="Xoay bản đồ sang phải 30 độ" title="Xoay phải 30°"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5.1 7.9A8 8 0 1 1 4 13"/><path class="cp-rotate-head" d="m3 3-.5 7 7-1.5Z"/></svg></button>
            </div>`;
        let target = map.getBearing();
        let ownRotation = false;
        let settle;
        function refresh() {
            if (!ownRotation) target = map.getBearing();
        }
        function rotate(value) {
            ownRotation = true;
            target = value;
            clearTimeout(settle);
            const animate = !matchMedia('(prefers-reduced-motion: reduce)').matches;
            map.setBearing(target, {animate, duration: 0.22});
            settle = setTimeout(() => { ownRotation = false; target = map.getBearing(); }, animate ? 260 : 0);
        }
        panel.querySelector('#map-rotate-left').addEventListener('click', () => rotate(target - 30));
        panel.querySelector('#map-rotate-right').addEventListener('click', () => rotate(target + 30));
        map.on('rotate', refresh);
        control.onRemove = () => { clearTimeout(settle); map.off('rotate', refresh); };
        L.DomEvent.disableClickPropagation(panel);
        L.DomEvent.disableScrollPropagation(panel);
        refresh();
        return panel;
    };
    return control.addTo(map);
}
