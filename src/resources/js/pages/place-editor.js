export function initPlaceEditor() {
    const form = document.querySelector('[data-place-editor]');
    if (!form) return;
    const get = selector => document.querySelector(selector);
    const feedback = get('[data-photo-feedback]');
    document.querySelectorAll('[data-place-back]').forEach(link => {
        link.addEventListener('click', event => {
            const previous = document.referrer ? new URL(document.referrer) : null;
            if (previous?.origin === location.origin && previous.pathname !== location.pathname && history.length > 1) {
                event.preventDefault();
                history.back();
            }
        });
    });
    const dialog = get('[data-place-crop]');
    const canvas = dialog.querySelector('canvas'), context = canvas.getContext('2d');
    const zoom = get('[data-crop-zoom]'), apply = get('[data-crop-apply]');
    const avatarInput = get('[data-avatar-file]'), galleryInput = get('[data-gallery-files]');
    const gallery = [], previewUrls = new Set();
    let picture, sourceUrl, x = 0, y = 0, drag, finishCrop, avatarSource, busy = false;
    const urlFor = file => { const url = URL.createObjectURL(file); previewUrls.add(url); return url; };
    const valid = file => {
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) {
            feedback.textContent = 'Chọn ảnh JPG, PNG hoặc WebP không quá 2 MB.';
            return false;
        }
        return true;
    };
    const setFiles = (input, files) => {
        const transfer = new DataTransfer();
        files.forEach(file => transfer.items.add(file));
        input.files = transfer.files;
    };
    function draw() {
        if (!picture) return;
        const scale = Math.max(640 / picture.naturalWidth, 640 / picture.naturalHeight) * Number(zoom.value);
        const width = picture.naturalWidth * scale, height = picture.naturalHeight * scale;
        x = Math.max(-(width - 640) / 2, Math.min((width - 640) / 2, x));
        y = Math.max(-(height - 640) / 2, Math.min((height - 640) / 2, y));
        context.fillStyle = '#fff'; context.fillRect(0, 0, 640, 640);
        context.drawImage(picture, (640 - width) / 2 + x, (640 - height) / 2 + y, width, height);
    }
    async function crop(file, round = false) {
        if (!valid(file)) return null;
        sourceUrl = URL.createObjectURL(file);
        try {
            const image = new Image(); image.src = sourceUrl;
            await image.decode();
            if (image.naturalWidth > 6000 || image.naturalHeight > 6000) throw new Error('Ảnh tối đa 6000 × 6000 pixel.');
            picture = image; x = y = 0; zoom.value = 1; draw();
            dialog.classList.toggle('is-avatar-crop', round);
            get('[data-crop-feedback]').textContent = '';
            dialog.showModal(); canvas.focus();
            return await new Promise(resolve => { finishCrop = resolve; });
        } catch (error) {
            feedback.textContent = error.message.includes('pixel') ? error.message : 'Không đọc được ảnh. Vui lòng chọn lại.';
            return null;
        } finally {
            URL.revokeObjectURL(sourceUrl); sourceUrl = picture = drag = null;
        }
    }
    function closeCrop(result = null) {
        if (busy) return;
        dialog.close();
        const done = finishCrop; finishCrop = null;
        done?.(result);
    }
    dialog.addEventListener('cancel', event => { event.preventDefault(); closeCrop(); });
    get('[data-crop-cancel]').addEventListener('click', () => closeCrop());
    get('[data-crop-reset]').addEventListener('click', () => { x = y = 0; zoom.value = 1; draw(); });
    zoom.addEventListener('input', draw);
    canvas.addEventListener('pointerdown', event => {
        if (busy || (event.pointerType === 'mouse' && event.button !== 0)) return;
        drag = {id: event.pointerId, x: event.clientX, y: event.clientY}; canvas.setPointerCapture(event.pointerId);
    });
    canvas.addEventListener('pointermove', event => {
        if (!drag || event.pointerId !== drag.id || busy) return;
        const ratio = 640 / canvas.getBoundingClientRect().width;
        x += (event.clientX - drag.x) * ratio; y += (event.clientY - drag.y) * ratio;
        drag.x = event.clientX; drag.y = event.clientY; draw();
    });
    ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(type => canvas.addEventListener(type, () => { drag = null; }));
    canvas.addEventListener('keydown', event => {
        const delta = {ArrowLeft: [-12, 0], ArrowRight: [12, 0], ArrowUp: [0, -12], ArrowDown: [0, 12]}[event.key];
        if (delta && !busy) { event.preventDefault(); x += delta[0]; y += delta[1]; draw(); }
    });
    apply.addEventListener('click', async () => {
        if (!picture || busy) return;
        busy = true; apply.disabled = true;
        try {
            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.94));
            if (!blob) throw new Error();
            busy = false;
            closeCrop(new File([blob], 'place-photo.jpg', {type: 'image/jpeg'}));
        } catch {
            get('[data-crop-feedback]').textContent = 'Không xuất được ảnh. Vui lòng thử lại.';
        } finally { busy = false; apply.disabled = false; }
    });
    async function existingFile(image) {
        const response = await fetch(image.src, {credentials: 'same-origin'});
        if (!response.ok) throw new Error();
        const blob = await response.blob();
        return new File([blob], 'existing-photo', {type: blob.type});
    }
    async function changeAvatar(source) {
        const result = await crop(source, true);
        if (!result) return;
        avatarSource = source;
        setFiles(avatarInput, [result]);
        const image = new Image(); image.src = urlFor(result); image.alt = 'Xem trước ảnh đại diện';
        get('[data-avatar-preview]').replaceChildren(image);
        get('[data-crop-avatar]').disabled = false;
        feedback.textContent = 'Đã chọn ảnh đại diện.';
    }
    get('[data-avatar-picker]').addEventListener('change', async event => {
        const source = event.target.files[0]; event.target.value = '';
        if (source) await changeAvatar(source);
    });
    get('[data-crop-avatar]').addEventListener('click', async () => {
        try { await changeAvatar(avatarSource || await existingFile(get('[data-avatar-preview] img'))); }
        catch { feedback.textContent = 'Không tải được ảnh đại diện. Vui lòng thử lại.'; }
    });
    const galleryCount = () => form.querySelectorAll('[data-existing-photo] input:not(:checked)').length + gallery.length;
    function renderGallery() {
        const host = get('[data-new-photos]'); host.replaceChildren();
        gallery.forEach((item, index) => {
            const tile = document.createElement('div'); tile.className = 'cp-place-gallery-item';
            const image = new Image(); image.src = item.url; image.alt = `Ảnh bổ sung mới ${index + 1}`;
            const edit = document.createElement('button'); edit.type = 'button'; edit.className = 'cp-place-crop-link'; edit.textContent = 'Chỉnh góc';
            edit.addEventListener('click', async () => {
                const result = await crop(item.source);
                if (result) { item.file = result; item.url = urlFor(result); renderGallery(); }
            });
            const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'cp-place-crop-link'; remove.textContent = 'Bỏ ảnh';
            remove.addEventListener('click', () => {
                if (item.replaces) { item.replaces.hidden = false; item.replaces.querySelector('input').checked = false; }
                gallery.splice(index, 1); renderGallery();
            });
            tile.append(image, edit, remove); host.append(tile);
        });
        setFiles(galleryInput, gallery.map(item => item.file));
        feedback.textContent = 'Đã cập nhật ảnh xem trước.';
    }
    get('[data-gallery-picker]')?.addEventListener('change', async event => {
        const sources = [...event.target.files]; event.target.value = '';
        for (const source of sources) {
            if (galleryCount() >= 3) { feedback.textContent = 'Tối đa 3 ảnh bổ sung. Hãy bỏ bớt ảnh trước khi thêm.'; break; }
            const result = await crop(source);
            if (result) { gallery.push({source, file: result, url: urlFor(result)}); renderGallery(); }
        }
    });
    form.querySelectorAll('[data-crop-existing]').forEach(button => button.addEventListener('click', async () => {
        const tile = button.closest('[data-existing-photo]');
        if (tile.querySelector('input').checked) { feedback.textContent = 'Bỏ chọn “Bỏ ảnh” trước khi chỉnh góc.'; return; }
        try {
            const source = await existingFile(tile.querySelector('img')), result = await crop(source);
            if (result) {
                tile.querySelector('input').checked = true; tile.hidden = true;
                gallery.push({source, file: result, url: urlFor(result), replaces: tile}); renderGallery();
            }
        } catch { feedback.textContent = 'Không tải được ảnh. Vui lòng thử lại.'; }
    }));
    form.addEventListener('submit', event => {
        if (dialog.open || galleryCount() > 3) { event.preventDefault(); feedback.textContent = 'Tối đa 3 ảnh bổ sung. Hoàn tất chỉnh ảnh trước khi lưu.'; }
    });
    window.addEventListener('pagehide', () => previewUrls.forEach(url => URL.revokeObjectURL(url)));
}
