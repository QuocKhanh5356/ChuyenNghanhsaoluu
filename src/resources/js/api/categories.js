import {ApiError, requestJson} from './http.js';

export async function fetchCategories(options = {}) {
    const payload = await requestJson('/api/categories', options);
    if (!Array.isArray(payload?.data) || !payload.data.every(item =>
        Number.isSafeInteger(item.id) && item.id > 0
        && typeof item.name === 'string' && typeof item.slug === 'string')) {
        throw new ApiError('Dữ liệu danh mục không hợp lệ.');
    }
    return payload.data;
}
