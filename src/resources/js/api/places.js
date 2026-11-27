import {ApiError, requestJson} from './http.js';

export function isPublicPlace(place) {
    return place && Number.isSafeInteger(place.id) && place.id > 0
        && typeof place.name === 'string' && typeof place.address === 'string'
        && typeof place.latitude === 'number' && Number.isFinite(place.latitude) && Math.abs(place.latitude) <= 90
        && typeof place.longitude === 'number' && Number.isFinite(place.longitude) && Math.abs(place.longitude) <= 180
        && Number.isSafeInteger(place.category?.id) && place.category.id > 0
        && typeof place.category.name === 'string' && typeof place.category.slug === 'string';
}

export async function fetchPlaces({q = '', category = '', region = 'all', page = 1, perPage = 12} = {}, options = {}) {
    const params = new URLSearchParams({page: String(page), per_page: String(perPage)});
    if (q) params.set('q', q);
    if (category) params.set('category', category);
    params.set('region', region);
    const payload = await requestJson('/api/places?' + params, options);
    const meta = payload?.meta;
    if (!Array.isArray(payload?.data) || !payload.data.every(isPublicPlace)
        || new Set(payload.data.map(place => place.id)).size !== payload.data.length
        || !meta || !Number.isSafeInteger(meta.current_page) || meta.current_page < 1
        || !Number.isSafeInteger(meta.last_page) || meta.last_page < 1
        || !Number.isSafeInteger(meta.total) || meta.total < 0
        || !Number.isSafeInteger(meta.per_page) || meta.per_page < 1 || meta.per_page > 50
        || payload.data.length > meta.per_page
        || (payload.data.length > 0 && (!Number.isSafeInteger(meta.from)
            || !Number.isSafeInteger(meta.to) || meta.from < 1 || meta.to - meta.from + 1 !== payload.data.length))) {
        throw new ApiError('Dữ liệu địa điểm không hợp lệ. Vui lòng thử lại.');
    }
    return {data: payload.data, meta};
}

export async function fetchPlace(id, options = {}) {
    if (!Number.isSafeInteger(id) || id < 1) throw new ApiError('Mã địa điểm không hợp lệ.');
    const payload = await requestJson('/api/places/' + id, options);
    if (!isPublicPlace(payload?.data) || payload.data.id !== id
        || !Array.isArray(payload.data.images) || !payload.data.images.every(image => Number.isSafeInteger(image.id) && image.id > 0 && image.url === '/place-images/' + image.id)
        || (payload.data.description !== null && typeof payload.data.description !== 'string')) {
        throw new ApiError('Thông tin chi tiết không hợp lệ. Vui lòng thử lại.');
    }
    return payload.data;
}
