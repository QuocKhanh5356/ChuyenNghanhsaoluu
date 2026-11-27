const icons = {
    'atm': {color: '#2463a6', markup: '<rect x="4" y="2" width="16" height="20" rx="2"/><text x="12" y="10" fill="currentColor" stroke="none" text-anchor="middle" font-size="6" font-weight="800" font-family="Arial,sans-serif">ATM</text><path d="M7 13h10M8 13v6h8v-6M11 16h2"/>'},
    'tram-xang': {color: '#b65c16', markup: '<path d="M4 22V4a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v18M2 22h15M6 5h7v6H6zM15 13h2a2 2 0 0 1 2 2v3a1.5 1.5 0 0 0 3 0V9l-4-4M19 6v4h3"/>'},
    'benh-vien': {color: '#bd3e4c', markup: '<path d="M4 22V5h16v17M2 22h20M9 22v-5h6v5M10 9h4M12 7v4M7 14h2M15 14h2"/>'},
    'nha-thuoc': {color: '#208459', markup: '<path d="M9 2h6v7h7v6h-7v7H9v-7H2V9h7z"/>'},
    'khach-san': {color: '#7954a7', markup: '<path d="M3 19V5M21 19V9a2 2 0 0 0-2-2h-7v8M3 15h18M3 18h18"/><rect x="5" y="8" width="5" height="5" rx="1"/>'},
    'rua-xe-o-to': {color: '#187eaa', markup: '<path d="m5 13 2-5h10l2 5M3 19v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4H3zM5 19v2M19 19v2M6 16h2M16 16h2M6 2v2M12 1v3M18 2v2"/>'},
    'dich-vu-cong-cong': {color: '#7954a7', markup: '<path d="m5 14 2-5h10l2 5M3 20v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4H3zM5 20v2M19 20v2M6 17h2M16 17h2M8 3h9M15 1l2 2-2 2"/>'},
    'tram-sac': {color: '#66851d', markup: '<rect x="4" y="2" width="13" height="20" rx="2"/><path d="m11 5-4 7h6l-4 7M17 7h2a2 2 0 0 1 2 2v8M20 17h2v3h-2z"/>'},
    'diem-uong-nuoc': {color: '#2463a6', markup: '<rect x="3" y="2" width="18" height="20" rx="3"/><path d="M9 18V6h4a4 4 0 0 1 0 8H9"/>'},
};

const fallback = {color: '#526e62', markup: '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0z"/><circle cx="12" cy="10" r="3"/>'};

export function createCategorySymbol(category, className = '') {
    const known = Object.hasOwn(icons, category.slug);
    const symbol = document.createElement('span');
    symbol.className = `cp-category-symbol ${className}`.trim();
    symbol.style.setProperty('--category-color', '#e94245');
    symbol.style.backgroundColor = '#e94245';
    symbol.style.color = '#fff';
    symbol.style.borderRadius = '50%';
    symbol.dataset.categoryIcon = known ? category.slug : 'other';
    symbol.setAttribute('role', 'img');
    symbol.setAttribute('aria-label', category.name);
    symbol.title = category.name;

    symbol.append(createCategoryIcon(category));
    if (category.icon_url) {
        const url = new URL(category.icon_url, location.origin);
        if (url.origin === location.origin && url.pathname.startsWith('/service-images/')) {
            const image = new Image();
            image.src = url.href;
            image.alt = '';
            image.addEventListener('load', () => symbol.replaceChildren(image));
        }
    }
    return symbol;
}

export function createCategoryIcon(category) {
    const icon = Object.hasOwn(icons, category.slug) ? icons[category.slug] : fallback;
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '1.8');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');
    svg.innerHTML = icon.markup;
    return svg;
}
