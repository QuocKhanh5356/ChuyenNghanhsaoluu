export function initProposalPage() {
    const input = document.getElementById('images');
    const previews = document.getElementById('image-previews');
    let urls = [];
    function clearPreviews() { urls.forEach(url => URL.revokeObjectURL(url)); urls = []; previews?.replaceChildren(); }
    input?.addEventListener('change', () => {
        clearPreviews();
        const files = Array.from(input.files);
        const invalid = files.length > 3 || files.some(file => !['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024);
        input.setCustomValidity(invalid ? 'Chọn tối đa 3 ảnh JPEG, PNG hoặc WebP, mỗi ảnh không quá 2 MB.' : '');
        document.getElementById('images-status').hidden = !invalid;
        document.getElementById('images-status').textContent = invalid ? input.validationMessage : '';
        if (invalid) return;
        files.forEach((file, index) => {
            const image = document.createElement('img');
            const url = URL.createObjectURL(file); urls.push(url);
            image.src = url; image.alt = `Ảnh xem trước ${index + 1}`;
            previews.append(image);
        });
    });
    window.addEventListener('pagehide', clearPreviews);
    document.getElementById('proposal-form')?.addEventListener('submit', event => {
        if (!document.getElementById('admin-latitude').value || !document.getElementById('admin-longitude').value) {
            event.preventDefault(); document.getElementById('admin-location-status').textContent = 'Hãy chọn vị trí trên bản đồ trước khi gửi.';
            document.getElementById('admin-place-map').focus();
        }
    });
    const decision = document.getElementById('decision');
    function updateDecision() {
        const reject = decision.value === 'reject';
        document.getElementById('reason').required = reject;
        document.getElementById('publish-option').hidden = reject;
        document.querySelector('#publish-option input').disabled = reject;
    }
    if (decision) { decision.addEventListener('change', updateDecision); updateDecision(); }
}
