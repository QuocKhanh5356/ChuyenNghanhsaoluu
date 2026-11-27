import {createCategorySymbol} from './category-icons.js';
import {renderVerifiedDetails} from './verified-details.js';
import {initUserReviews} from './user-reviews.js';

export function initDetailProfile() {
    const userReviews = initUserReviews();
    const get = id => document.getElementById(id);
    let current = null;
    const paths = {
        'detail-directions': '<path d="m12 2 10 10-10 10L2 12 12 2Z"/><path d="M7 16v-5h9m-3-3 3 3-3 3"/>',
        'save': '<path d="M6 3h12v18l-6-4-6 4V3Z"/>',
        'detail-share': '<circle cx="18" cy="4" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="20" r="3"/><path d="m9 10 6-4M9 14l6 4"/>',
    };
    document.querySelectorAll('.cp-detail-action').forEach(button => {
        const slot = button.querySelector('span');
        slot.innerHTML = '<svg viewBox="0 0 24 24">'+paths[button.id || 'save']+'</svg>';
    });
    const tabs = [...document.querySelectorAll('[data-detail-section]')];
    function selectTab(tab) {
        tabs.forEach(other => {
            const selected = other === tab;
            other.setAttribute('aria-pressed', String(selected));
            other.setAttribute('aria-selected', String(selected));
            other.tabIndex = selected ? 0 : -1;
            get(other.dataset.detailSection).hidden = !selected;
        });
    }
    tabs.forEach((tab,index) => {
        tab.addEventListener('click', () => selectTab(tab));
        tab.addEventListener('keydown', event => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
            event.preventDefault();
            const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : (index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
            selectTab(tabs[next]); tabs[next].focus();
        });
    });
    get('detail-share').addEventListener('click', async () => {
        if (!current) return;
        const url = new URL('/', location.origin); url.searchParams.set('place', current.id);
        const status = get('detail-action-status');
        try {
            await navigator.clipboard.writeText(url.href);
            status.textContent = 'Đã sao chép liên kết địa điểm.';
        } catch { status.textContent = 'Liên kết địa điểm: '+url.href; }
        status.hidden = false;
    });
    function reset() {
        userReviews.reset();
        current = null;
        get('detail-cover').replaceChildren();
        get('detail-cover').append(Object.assign(document.createElement('span'), {className: 'cp-detail-cover-empty', textContent: 'Đang tải ảnh địa điểm…'}));
        get('detail-phone').hidden = true; get('detail-phone').removeAttribute('href'); get('detail-phone').textContent = '';
        get('detail-phone-empty').hidden = false;
        get('detail-directions').disabled = true; get('detail-share').disabled = true;
        get('detail-photo-count').textContent = '0 ảnh'; get('detail-photos-empty').hidden = false;
        get('detail-action-status').hidden = true;
        selectTab(tabs[0]);
        renderVerifiedDetails({name:'',address:''});
    }
    function render(place) {
        current = place;
        renderVerifiedDetails(place);
        userReviews.show(place);
        get('detail-directions').disabled = false; get('detail-share').disabled = false;
        const cover = get('detail-cover'); cover.replaceChildren();
        const fallback = document.createElement('span'); fallback.className = 'cp-detail-cover-empty';
        fallback.append(createCategorySymbol(place.category), Object.assign(document.createElement('span'), {textContent:'Chưa có ảnh địa điểm'}));
        cover.append(fallback);
        if (place.images.length) {
            const link = document.createElement('a'); link.href = place.images[0].url; link.target = '_blank'; link.rel = 'noopener';
            const image = document.createElement('img'); image.src = link.href; image.alt = place.name;
            image.addEventListener('error', () => link.remove(), {once:true});
            link.append(image); cover.append(link);
        }
        get('detail-photo-count').textContent = place.images.length+' ảnh';
        get('detail-photos-empty').hidden = place.images.length > 0;
        const phone = place.verified_details?.phone ?? place.description?.match(/(?:Điện thoại theo danh bạ|Điện thoại|Số điện thoại)\s*:\s*(\+?[\d ()-]{8,24})/i)?.[1]?.trim();
        if (phone && phone.replace(/\D/g,'').length >= 8) {
            get('detail-phone').textContent = phone; get('detail-phone').href = 'tel:'+phone.replace(/[^\d+]/g,'');
            get('detail-phone').hidden = false; get('detail-phone-empty').hidden = true;
        }
    }
    return {reset, render};
}
