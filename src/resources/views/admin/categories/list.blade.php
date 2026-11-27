<section class="cp-admin-card cp-admin-table-card cp-services-card">
    <div class="cp-admin-table-top"><div class="cp-admin-title-count"><h2>Dịch vụ</h2><span>{{ $serviceCategories instanceof \Illuminate\Contracts\Pagination\Paginator ? $serviceCategories->total() : $serviceCategories->count() }} dịch vụ</span></div><a class="cp-admin-btn" href="{{ route('admin.categories.create') }}">+ Thêm dịch vụ</a></div>
    <div class="cp-admin-table-wrap" tabindex="0" role="region" aria-label="Dịch vụ"><table class="cp-admin-table cp-services-table">
        <thead><tr><th scope="col">Tên dịch vụ</th><th scope="col">Địa điểm</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead>
        <tbody>
        @forelse ($serviceCategories as $category)
            <tr id="service-{{ $category->id }}" data-service-row="{{ $category->id }}" @class(['cp-services-row', 'is-selected' => (string) request('category_id') === (string) $category->id])>
                <td><div class="cp-admin-service-choice">
                    @if((string) request('category_id') === (string) $category->id)
                        <button type="button" class="cp-admin-list-toggle" data-toggle-places aria-controls="managed-places" aria-expanded="true" aria-label="Thu gọn danh sách địa điểm" title="Thu gọn danh sách địa điểm"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg></button>
                    @else
                        <a href="{{ route('admin.categories.index', ['category_id' => $category->id]) }}#service-{{ $category->id }}" class="cp-admin-list-toggle" aria-label="Xem địa điểm {{ $category->name }}" title="Xem địa điểm {{ $category->name }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg></a>
                    @endif
                    <span class="cp-admin-service-symbol" data-service-slug="{{ $category->slug }}" data-service-name="{{ $category->name }}" data-service-image="{{ $category->imageUrl() }}" aria-hidden="true"></span>
                    @if((string) request('category_id') === (string) $category->id)
                        <button type="button" class="cp-admin-service-link is-active" data-toggle-places aria-controls="managed-places" aria-expanded="true">{{ $category->name }}</button>
                    @else
                        <a href="{{ route('admin.categories.index', ['category_id' => $category->id]) }}#service-{{ $category->id }}" class="cp-admin-service-link">{{ $category->name }}</a>
                    @endif
                </div></td><td data-label="Địa điểm"><span class="cp-service-count">{{ $category->places_count }}</span></td>
                <td data-label="Trạng thái">
                    <form method="POST" action="{{ route('admin.categories.status', $category) }}" data-service-status data-service-name="{{ $category->name }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="revision" value="{{ \App\Support\AdminRecordVersion::token($category) }}">
                        <input type="hidden" name="is_active" value="{{ $category->is_active ? '0' : '1' }}">
                        <button type="submit" @class(['cp-service-status-button', 'is-paused' => !$category->is_active]) aria-pressed="{{ $category->is_active ? 'true' : 'false' }}" aria-label="{{ $category->is_active ? 'Tạm dừng' : 'Kích hoạt' }} dịch vụ {{ $category->name }}"><span aria-hidden="true"></span><span data-status-label>{{ $category->is_active ? 'Hoạt động' : 'Tạm dừng' }}</span></button>
                        <small data-service-status-feedback role="status"></small>
                    </form>
                </td>
                <td data-label="Thao tác"><div class="cp-admin-row-actions"><a class="cp-service-add-place" href="{{ route('admin.places.create', ['category_id' => $category->id]) }}">+ Thêm địa điểm</a><a href="{{ route('admin.categories.edit', $category) }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 4 5 5M4 20l5-1L21 7a2 2 0 0 0-4-4L5 15l-1 5Z"/></svg>Sửa</a>
                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Xóa dịch vụ này?">
                        @csrf @method('DELETE')<input type="hidden" name="revision" value="{{ \App\Support\AdminRecordVersion::token($category) }}"><button type="submit" class="cp-admin-danger-link">Xóa</button>
                    </form>
                </div></td>
            </tr>
            @if((string) request('category_id') === (string) $category->id)
                <tr class="cp-admin-service-details" data-service-details="{{ $category->id }}"><td colspan="4">
                    @include('admin.places.list', ['categories' => $placeCategories, 'inlineService' => true])
                </td></tr>
            @endif
        @empty<tr><td colspan="4"><div class="cp-admin-empty">Chưa có dịch vụ.</div></td></tr>@endforelse
        </tbody>
    </table></div>
    @if($serviceCategories instanceof \Illuminate\Contracts\Pagination\Paginator && $serviceCategories->hasPages())<div class="cp-admin-pagination cp-account-group-pagination">{{ $serviceCategories->links('pagination::bootstrap-5') }}</div>@endif
</section>
