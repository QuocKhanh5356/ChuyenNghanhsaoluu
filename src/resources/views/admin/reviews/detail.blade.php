<div class="cp-review-place-info">
    <h3>{{ $place->name }}</h3><p class="cp-review-category">{{ $place->category->name }}</p>
    <p class="cp-review-meta"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>{{ $place->address }}</p>
    <p class="cp-review-meta"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M4 22v-3a8 8 0 0 1 16 0v3"/></svg>{{ $place->submitter?->name ?? 'Tài khoản không còn tồn tại' }} · {{ $place->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</p>
    @if($place->description)<details class="cp-review-more"><summary>Thông tin bổ sung</summary><p class="cp-preserve-lines">{{ $place->description }}</p></details>@endif
</div>
<div class="cp-review-photos"><h3>Ảnh đóng góp</h3>
    @if($place->images->isNotEmpty())
    <div class="cp-review-photo-strip">@foreach($place->images as $image)<button type="button" data-review-photo="{{ route('place-images.show', $image) }}" aria-label="Xem ảnh {{ $loop->iteration }}"><img src="{{ route('place-images.show', $image) }}" alt="Ảnh {{ $loop->iteration }} của {{ $place->name }}" loading="lazy"></button>@endforeach</div>
    @else<p class="cp-review-no-photos">Không có ảnh đính kèm.</p>@endif
</div>
<div class="cp-review-position"><h3>Vị trí đề xuất</h3><div id="review-location-map" data-lat="{{ $place->latitude }}" data-lng="{{ $place->longitude }}" aria-label="Vị trí {{ $place->name }} trên bản đồ"></div><p data-review-map-warning hidden role="status">Chưa tải được bản đồ nền. Vui lòng kiểm tra kết nối.</p></div>
@if($place->status === 'pending')
<form method="POST" action="{{ route('admin.reviews.store', $place) }}" class="cp-review-decision" id="review-form">
    @csrf<input type="hidden" name="revision" value="{{ old('revision', $revision) }}"><input type="hidden" name="workspace" value="1"><input type="hidden" name="sort" value="{{ $sort }}"><input type="hidden" name="review_status" value="{{ $status }}"><input type="hidden" name="q" value="{{ request('q') }}"><input type="hidden" name="category_id" value="{{ request('category_id') }}">
    <input type="hidden" name="is_public" value="0"><label class="cp-review-publish"><input type="checkbox" name="is_public" value="1" @checked($place->category->is_active && old('is_public', true)) @disabled(!$place->category->is_active)> Công khai sau khi duyệt</label>
    @if(!$place->category->is_active)<p class="cp-review-category-warning">Dịch vụ đang tạm dừng. Địa điểm sẽ được duyệt ở chế độ ẩn.</p>@endif
    <div class="cp-review-decision-buttons"><button class="cp-admin-btn cp-review-reject" type="button" data-review-reject>Từ chối</button><button class="cp-admin-btn" type="submit" name="decision" value="approve">Duyệt đóng góp</button></div>
    <dialog class="cp-review-reject-dialog" data-review-reject-dialog aria-labelledby="reject-dialog-title" data-reopen="{{ old('decision') === 'reject' ? 'true' : 'false' }}"><h2 id="reject-dialog-title">Từ chối đóng góp</h2><p>Lý do sẽ hiển thị cho người đóng góp.</p><label for="review-reason">Lý do từ chối</label><textarea id="review-reason" name="reason" rows="4" maxlength="2000" placeholder="Nhập thông tin cần kiểm tra hoặc bổ sung">{{ old('reason') }}</textarea><div><button class="cp-admin-btn cp-admin-btn-light" type="button" data-review-reject-cancel>Hủy</button><button class="cp-admin-btn cp-review-reject" name="decision" value="reject" type="submit">Xác nhận từ chối</button></div></dialog>
</form>
@elseif($place->status === 'rejected')
<div class="cp-review-result">@if($place->rejection_reason)<p class="cp-preserve-lines">{{ $place->rejection_reason }}</p>@endif
    <form method="POST" action="{{ route('admin.reviews.destroy', $place) }}" data-confirm="Chuyển đóng góp đã từ chối này vào thùng rác?">@csrf @method('DELETE')<input type="hidden" name="revision" value="{{ $revision }}"><button class="cp-admin-btn cp-review-reject" type="submit">Xóa đóng góp</button></form>
</div>
@endif
<dialog class="cp-review-photo-dialog" data-review-photo-dialog aria-label="Ảnh đóng góp phóng lớn"><button type="button" class="cp-admin-btn cp-admin-btn-light" data-review-photo-close>Đóng ×</button><img alt="Ảnh đóng góp phóng lớn"></dialog>
