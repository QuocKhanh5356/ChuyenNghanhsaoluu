<section class="cp-map-column" aria-labelledby="map-heading">
    <div class="cp-map-toolbar">
        <h2 id="map-heading"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 5 6-2 6 2 6-2v16l-6 2-6-2-6 2V5ZM9 3v16M15 5v16"/></svg>Bản đồ khu vực</h2>
        <div class="cp-view-switch" role="group" aria-label="Cách hiển thị">
            <button type="button" id="show-map" class="is-active" aria-pressed="true">Bản đồ</button>
            <button type="button" id="show-list" aria-pressed="false">Danh sách</button>
        </div>
    </div>
    <div class="cp-map-panel" id="map-panel">
        <span id="map-region-label" class="visually-hidden">Tất cả 4 phường</span>
        <div id="map-warning" class="cp-map-warning" role="status" hidden>
            <span>Một phần bản đồ nền chưa tải được. Bạn vẫn có thể xem danh sách địa điểm.</span>
            <button type="button" id="retry-map" class="cp-api-link">Thử tải lại bản đồ</button>
        </div>
        <div class="cp-map-canvas">
            <div id="map" aria-label="Bản đồ địa điểm công khai, có thể đánh dấu vùng làm việc hình tròn"></div>
            <p id="location-status" class="cp-location-status" role="status" aria-live="polite" hidden></p>
            <button type="button" id="locate-me" class="cp-fit-points" aria-label="Xem vị trí hiện tại của tôi" title="Vị trí của tôi"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="5" fill="currentColor"/></svg></button>
        </div>
    </div>
</section>
