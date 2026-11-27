export class ApiError extends Error {
    constructor(message, status = 0) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
    }
}

export async function requestJson(url, {signal, timeout = 12000} = {}) {
    const controller = new AbortController();
    const cancel = () => controller.abort();
    if (signal?.aborted) controller.abort();
    signal?.addEventListener('abort', cancel, {once: true});
    let expired = false;
    const timer = setTimeout(() => { expired = true; controller.abort(); }, timeout);
    try {
        const response = await fetch(url, {
            headers: {Accept: 'application/json'}, credentials: 'same-origin',
            cache: 'no-store', signal: controller.signal,
        });
        if (!response.ok) {
            let message = response.status === 404 ? 'Địa điểm không tồn tại hoặc không còn công khai.'
                : 'Không tải được dữ liệu. Vui lòng thử lại.';
            if (response.status === 422) {
                const error = await response.json().catch(() => null);
                const messages = Object.values(error?.errors ?? {}).flat();
                if (typeof messages[0] === 'string') message = messages[0];
            }
            throw new ApiError(message, response.status);
        }
        try { return await response.json(); }
        catch { throw new ApiError('Dữ liệu trả về không hợp lệ. Vui lòng thử lại.'); }
    } catch (error) {
        if (expired) throw new ApiError('Kết nối quá lâu. Vui lòng thử lại.');
        if (error.name === 'AbortError' || error instanceof ApiError) throw error;
        throw new ApiError('Không kết nối được hệ thống. Vui lòng thử lại.');
    } finally {
        clearTimeout(timer);
        signal?.removeEventListener('abort', cancel);
    }
}
