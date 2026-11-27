import L from 'leaflet';

export function createNavigationMarker(coordinates, kind, label, current = false) {
    const destination = kind === 'destination';
    const content = document.createElement('span');
    content.setAttribute('aria-hidden', 'true');
    if (destination) {
        content.innerHTML = '<svg class="cp-destination-map-pin" viewBox="0 0 40 48"><ellipse cx="20" cy="45" rx="8" ry="2" fill="#8c263b" opacity=".18"/><path d="M20 45s15-14.6 15-26A15 15 0 0 0 5 19c0 11.4 15 26 15 26Z" fill="#e44750" stroke="white" stroke-width="2.5"/><path d="M20 5A14 14 0 0 0 6 19c0 9 10 20 14 24V5Z" fill="#ee6168" opacity=".7"/><circle cx="20" cy="19" r="6.5" fill="white"/><circle cx="20" cy="19" r="2.6" fill="#e44750"/></svg>';
    } else {
        content.innerHTML = '<span class="cp-origin-map-halo"></span><span class="cp-origin-map-core"></span>';
    }
    return L.marker(coordinates, {
        icon: L.divIcon({
            className: `cp-position-marker cp-position-${destination ? 'destination' : 'origin'}${current ? ' cp-current-location' : ''}`,
            html: content, iconSize: destination ? [40, 48] : [30, 30],
            iconAnchor: destination ? [20, 45] : [15, 15], tooltipAnchor: destination ? [0, -38] : [0, -15],
            popupAnchor: destination ? [0, -40] : [0, -16],
        }),
        title: label, alt: label, zIndexOffset: current ? 1600 : destination ? 1500 : 1400,
    });
}
