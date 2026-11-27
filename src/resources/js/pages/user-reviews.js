import {renderPlaceRating, renderDetailRating} from './verified-details.js';
import {ratingStars as stars} from './rating-stars.js';


export function initUserReviews() {
    const get = id => document.getElementById(id);
    const root = get('user-reviews'), form = get('place-review-form');
    const summary = get('user-review-summary'), list = get('user-review-list'), feedback = get('user-review-feedback');
    let current = null, page = 1, sequence = 0, controller, saving = false;
    const node = (tag, text, className = '') => Object.assign(document.createElement(tag), {textContent: text, className});
    const setFeedback = text => { feedback.textContent = text; feedback.hidden = !text; };
    const disableForm = disabled => { form?.querySelectorAll('input,textarea,button').forEach(control => { control.disabled = disabled; }); };
    function paint(value = Number(form?.querySelector('[name=rating]:checked')?.value || 0)) {
        form?.querySelectorAll('.cp-review-star-picker label').forEach((label, i) => label.classList.toggle('is-filled', i < value));
        if (form) get('user-review-star-label').textContent = value ? `${value} sao` : 'Chọn số sao';
    }
    form?.querySelectorAll('[name=rating]').forEach(input => input.addEventListener('change', () => paint()));
    form?.querySelectorAll('.cp-review-star-picker label').forEach((label, index) => label.addEventListener('pointerenter', () => { if (!saving) paint(index + 1); }));
    form?.querySelector('.cp-review-star-picker').addEventListener('pointerleave', () => paint());

    function render(result, hydrate) {
        summary.replaceChildren();
        const score = document.createElement('div'); score.className = 'cp-user-review-score';
        score.append(node('strong', result.summary.average === null ? '—' : result.summary.average.toLocaleString('vi-VN')), stars(result.summary.average || 0), node('span', result.summary.count ? `${result.summary.count} đánh giá trên StartMap` : 'Chưa có đánh giá trên StartMap'));
        summary.append(score);
        if (result.summary.count) {
            const bars = document.createElement('div'); bars.className = 'cp-user-review-bars';
            result.summary.stars.forEach(item => {
                const row = document.createElement('div');
                const track = document.createElement('span'); const fill = document.createElement('i');
                fill.style.width = `${item.count / result.summary.count * 100}%`; track.append(fill);
                row.append(node('span', `${item.rating}`), track, node('span', `${item.count}`)); bars.append(row);
            });
            summary.append(bars);
        }
        current.review_summary = {count: result.summary.count, average: result.summary.average};
        renderDetailRating(current);
        document.querySelectorAll(`.cp-place-card[data-id="${current.id}"] .cp-result-rating`).forEach(label => renderPlaceRating(label, current));
        list.replaceChildren();
        result.data.forEach(review => {
            const card = document.createElement('article'); card.className = 'cp-user-review-card';
            const header = document.createElement('div'); header.className = 'cp-user-review-card-heading';
            header.append(node('span', review.name.trim().charAt(0).toUpperCase() || '?', 'cp-user-review-avatar'), node('strong', review.name));
            card.append(header, stars(review.rating));
            const date = new Date(review.updated_at);
            if (!Number.isNaN(date.getTime())) card.append(node('time', new Intl.DateTimeFormat('vi-VN', {timeZone: 'Asia/Ho_Chi_Minh', dateStyle: 'medium'}).format(date)));
            if (review.comment) card.append(node('p', review.comment));
            list.append(card);
        });
        if (hydrate && form) {
            form.reset();
            if (result.mine) {
                form.querySelector(`[name=rating][value="${result.mine.rating}"]`).checked = true;
                get('place-review-comment').value = result.mine.comment || '';
            }
            get('user-review-submit').textContent = result.mine ? 'Cập nhật đánh giá' : 'Gửi đánh giá';
            paint();
        }
        page = result.meta.current_page;
        get('user-review-pagination').hidden = result.meta.last_page <= 1;
        get('user-review-page').textContent = `${page} / ${result.meta.last_page}`;
        get('user-review-prev').disabled = page <= 1;
        get('user-review-next').disabled = page >= result.meta.last_page;
    }
    const endpoint = id => root.dataset.url.replace('__PLACE__', String(id));
    async function load(nextPage = 1, hydrate = false) {
        const id = current?.id; if (!id) return;
        const activeSequence = ++sequence;
        controller?.abort(); controller = new AbortController();
        get('user-review-retry').hidden = true; setFeedback('');
        try {
            const response = await fetch(`${endpoint(id)}?page=${nextPage}`, {credentials: 'same-origin', headers: {Accept: 'application/json'}, signal: controller.signal});
            if (!response.ok) throw new Error();
            const result = await response.json();
            if (activeSequence !== sequence || current?.id !== id) return;
            render(result, hydrate); disableForm(false);
        } catch (error) {
            if (error.name === 'AbortError' || activeSequence !== sequence) return;
            setFeedback('Không tải được đánh giá. Vui lòng thử lại.'); get('user-review-retry').hidden = false;
        }
    }
    form?.addEventListener('submit', async event => {
        event.preventDefault(); if (!current || saving) return;
        const id = current.id;
        const data = {rating: Number(form.querySelector('[name=rating]:checked').value), comment: get('place-review-comment').value};
        saving = true; disableForm(true); setFeedback('Đang lưu đánh giá…');
        try {
            const response = await fetch(endpoint(id), {method: 'POST', credentials: 'same-origin', headers: {Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content}, body: JSON.stringify(data)});
            const result = await response.json();
            if (!response.ok) throw new Error(Object.values(result.errors || {}).flat()[0] || result.message || 'Không lưu được đánh giá.');
            if (current?.id !== id) return;
            await load(1, true); setFeedback(result.message);
        } catch (error) { if (current?.id === id) setFeedback(error instanceof SyntaxError ? 'Phiên đăng nhập đã thay đổi. Vui lòng tải lại trang.' : error.message); }
        finally { saving = false; if (current?.id === id) disableForm(false); }
    });
    get('user-review-prev').addEventListener('click', () => load(page - 1));
    get('user-review-next').addEventListener('click', () => load(page + 1));
    get('user-review-retry').addEventListener('click', () => load(1, true));
    function reset() {
        current = null; sequence++; controller?.abort(); summary.replaceChildren(node('p', 'Đang tải đánh giá…')); list.replaceChildren();
        form?.reset(); paint(); disableForm(true); setFeedback(''); get('user-review-pagination').hidden = true; get('user-review-retry').hidden = true;
    }
    return {reset, show: place => { reset(); current = place; load(1, true); }};
}
