<section class="cp-results" aria-labelledby="results-heading" hidden>
    <div class="cp-list-heading"><h2 id="results-heading">Kết quả tìm kiếm</h2><span id="result-count" role="status" aria-live="polite">Đang tải…</span></div>
    <p id="active-filters" class="visually-hidden">Hãy chọn loại tiện ích để xem địa điểm.</p>
    <p id="list-note" class="visually-hidden">Đang tải</p>
    <div id="place-results-body" aria-busy="true">
        <p id="places-loading" class="cp-api-loading" role="status">Đang tải địa điểm từ hệ thống…</p>
        <div id="places-error" class="cp-api-error" role="alert" hidden>
            <h3>Chưa tải được địa điểm</h3>
            <p id="places-error-message"></p>
            <button type="button" id="retry-places" class="btn cp-btn-primary">Thử lại</button>
        </div>
        <div id="place-list" class="cp-place-grid"></div>
        <div id="empty-state" class="cp-empty-state" hidden>
            <span aria-hidden="true">⌕</span><h3>Chưa có địa điểm phù hợp</h3>
            <p>Thử từ khóa khác hoặc đặt lại bộ lọc.</p>
            <button type="button" id="empty-reset" class="btn cp-btn-primary">Đặt lại bộ lọc</button>
        </div>
    </div>
    <nav id="places-pagination" class="cp-api-pagination" aria-label="Phân trang địa điểm" hidden>
        <button type="button" id="previous-page" disabled aria-label="Trang trước">←</button>
        <span id="page-label" aria-live="polite"></span>
        <button type="button" id="next-page" disabled aria-label="Trang sau">→</button>
    </nav>
    <noscript><p class="alert alert-warning">Vui lòng bật JavaScript để sử dụng bản đồ và bộ lọc.</p></noscript>
</section>
