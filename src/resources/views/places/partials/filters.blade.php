<aside class="cp-filter-panel" aria-labelledby="filter-heading">
    <details id="filters-disclosure" class="cp-filter-disclosure" open>
        <summary class="cp-panel-heading"><h2 id="filter-heading">Tìm kiếm địa điểm</h2></summary>
        <form id="place-search-form">
            <div class="mb-3">
                <label for="place-query" class="visually-hidden">Tên địa điểm hoặc địa chỉ</label>
                <div class="cp-search-input"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/></svg><input class="form-control" id="place-query" name="q" type="search" placeholder="Tên địa điểm hoặc địa chỉ" maxlength="200"></div>
            </div>
            <div class="mb-3">
                <label for="place-region" class="form-label">Khu vực</label>
                <select id="place-region" class="form-select" aria-describedby="region-help">
                    <option value="all">Tất cả 4 phường</option>
                    <option value="tra-vinh">Phường Trà Vinh</option>
                    <option value="hoa-thuan">Phường Hòa Thuận</option>
                    <option value="nguyet-hoa">Phường Nguyệt Hóa</option>
                    <option value="long-duc">Phường Long Đức</option>
                </select>
                <p id="region-help" class="visually-hidden">Bốn phường thuộc tỉnh Vĩnh Long sau sáp nhập.</p>
            </div>
            <div class="mb-3">
                <label for="place-category" class="form-label">Loại tiện ích</label>
                <select id="place-category" name="category" class="form-select" disabled><option value="">Trống</option></select>
                <p id="category-source" class="cp-field-help" role="status">Đang tải danh mục…</p>
                <button type="button" id="retry-categories" class="cp-api-link" hidden>Thử tải lại danh mục</button>
            </div>
            <button type="submit" class="btn cp-btn-primary cp-search-submit w-100"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>Tìm địa điểm</button>
            <button type="button" id="clear-filters" class="cp-clear-btn"><span aria-hidden="true">↻</span> Đặt lại bộ lọc</button>
        </form>
    </details>
    @include('places.partials.results')
</aside>
