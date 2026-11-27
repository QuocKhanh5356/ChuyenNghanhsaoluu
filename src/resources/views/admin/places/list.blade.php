<section id="managed-places" @class(['cp-admin-card', 'cp-admin-table-card', 'cp-trash-card' => $trash])>
@unless($inlineService ?? false)
    <div class="cp-admin-table-top"><div class="cp-admin-title-count"><h2>{{ $trash ? 'Thùng rác' : 'Địa điểm' }}</h2><span>{{ $places->total() }} địa điểm</span></div>@unless($trash)<a class="cp-admin-btn" href="{{ route('admin.places.create') }}">+ Thêm địa điểm</a>@endunless</div>
@unless($trash)
<details class="cp-admin-filters" @if(request()->filled($queryField) || request()->filled('category_id') || request()->filled('status')) open @endif>
<summary>Tìm kiếm và lọc</summary>
<form method="GET" action="{{ route($listRoute) }}#managed-places" class="cp-admin-search cp-admin-search-wide">
    @if ($trash)<input type="hidden" name="view" value="trash">@endif
    <div><label for="admin-query">Tên hoặc địa chỉ</label><input id="admin-query" name="{{ $queryField }}" type="search" value="{{ request($queryField) }}" maxlength="200" placeholder="Tìm địa điểm"></div>
    <div><label for="admin-category">Dịch vụ</label><select id="admin-category" name="category_id">@unless($inlineService ?? false)<option value="">Tất cả dịch vụ</option>@endunless
        @foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}{{ $category->is_active ? '' : ' — đã tắt' }}</option>@endforeach</select></div>
    <div><label for="admin-status">Trạng thái duyệt</label><select id="admin-status" name="status"><option value="">Tất cả</option><option value="approved" @selected(request('status') === 'approved')>Đã duyệt</option><option value="pending" @selected(request('status') === 'pending')>Chờ duyệt</option><option value="rejected" @selected(request('status') === 'rejected')>Đã từ chối</option></select></div>
    <button class="cp-admin-btn" type="submit">Tìm kiếm</button><a class="cp-admin-text-link" href="{{ route($listRoute, $trash ? ['view' => 'trash'] : []) }}">Xóa bộ lọc</a>
</form>
</details>
@endunless
@endunless
    <div class="cp-admin-table-wrap" tabindex="0" role="region" aria-label="{{ $trash ? 'Địa điểm đã xóa' : 'Danh sách địa điểm' }}"><table class="cp-admin-table cp-admin-places-table">
        <thead><tr><th scope="col">Địa điểm</th>@unless($inlineService ?? false)<th scope="col">Dịch vụ</th>@endunless @unless($trash)<th scope="col">Trạng thái</th>@endunless<th scope="col">Thao tác</th></tr></thead>
        <tbody>
        @forelse ($places as $place)
            <tr>
                <td><div class="cp-admin-place-identity">
                    <span class="cp-admin-place-thumb">
                        @if ($photo = $place->images->first())
                            <img src="{{ route('place-images.show', $photo) }}" alt="Ảnh {{ $place->name }}" loading="lazy" width="64" height="56">
                        @else
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m3 17 5-5 4 4 3-3 6 6"/></svg>
                        @endif
                    </span>
                    <div><strong>{{ $place->name }}</strong><small>{{ $place->address }}</small></div>
                </div></td>
                @unless($inlineService ?? false)
                <td data-label="Dịch vụ">{{ $place->category->name }}@if (! $place->category->is_active)<small>Dịch vụ đã tắt</small>@endif</td>
                @endunless
                @unless($trash)
                <td data-label="Trạng thái">
                        @php($active = $place->is_public && $place->status === 'approved')
                        <form method="POST" action="{{ route('admin.places.visibility', $place) }}" data-place-status data-place-name="{{ $place->name }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="revision" value="{{ \App\Support\AdminRecordVersion::token($place) }}">
                            <input type="hidden" name="is_public" value="{{ $active ? '0' : '1' }}">
                            <button type="submit" @class(['cp-service-status-button', 'is-paused' => !$active]) aria-pressed="{{ $active ? 'true' : 'false' }}" aria-label="{{ $active ? 'Tạm dừng' : 'Kích hoạt' }} địa điểm {{ $place->name }}" @disabled($place->status !== 'approved' || (!$place->category->is_active && !$active)) title="{{ $place->status !== 'approved' ? 'Cần duyệt địa điểm trước khi kích hoạt' : (!$place->category->is_active ? 'Dịch vụ đang tạm dừng' : 'Nhấn để đổi trạng thái') }}"><span aria-hidden="true"></span><span data-status-label>{{ $active ? 'Hoạt động' : 'Tạm dừng' }}</span></button>
                            <small data-service-status-feedback role="status"></small>
                        </form>
                </td>
                @endunless
                <td data-label="Thao tác"><div class="cp-admin-row-actions">
                    @if ($trash)
                        <form method="POST" action="{{ route('admin.places.restore', $place) }}" data-confirm="Khôi phục địa điểm này ở chế độ ẩn?">@csrf @method('PATCH')<input type="hidden" name="revision" value="{{ \App\Support\AdminRecordVersion::token($place) }}"><button type="submit">Khôi phục</button></form>
                        <form method="POST" action="{{ route('admin.places.force-destroy', $place) }}" data-confirm="Xóa vĩnh viễn {{ $place->name }}? Dữ liệu và ảnh liên quan sẽ bị xóa, không thể khôi phục.">@csrf @method('DELETE')<input type="hidden" name="revision" value="{{ \App\Support\AdminRecordVersion::token($place) }}"><button type="submit" class="cp-admin-danger-link">Xóa vĩnh viễn</button></form>
                    @else
                        <a href="{{ route('admin.places.edit', $place) }}">Sửa</a>
                        <form method="POST" action="{{ route('admin.places.destroy', $place) }}" data-confirm="Chuyển địa điểm này vào thùng rác và ẩn khỏi trang tra cứu?">@csrf @method('DELETE')<input type="hidden" name="revision" value="{{ \App\Support\AdminRecordVersion::token($place) }}"><button type="submit" class="cp-admin-danger-link">Xóa</button></form>
                    @endif
                </div></td>
            </tr>
        @empty<tr><td colspan="{{ $trash || ($inlineService ?? false) ? 3 : 4 }}"><div class="cp-admin-empty">{{ $trash ? 'Thùng rác trống.' : 'Không tìm thấy địa điểm.' }}</div></td></tr>@endforelse
        </tbody>
    </table></div>
@if($places->hasPages())<div class="cp-admin-pagination cp-account-group-pagination">{{ $places->links('pagination::bootstrap-5') }}</div>@endif
</section>
