@extends('admin.layout')
@section('title', 'Xử lý đề xuất | StartMap')
@section('admin-title', 'Chi tiết kiểm duyệt')
@section('admin-description', 'Đối chiếu thông tin và ảnh; quyết định được ghi lại trong lịch sử.')
@section('admin-content')
<p>Người gửi: <strong>{{ $place->submitter->name }}</strong> · <a href="{{ route('admin.places.edit', $place) }}">Chỉnh sửa thông tin địa điểm</a></p>
@include('proposals.partials.details')
@if ($place->status === 'pending')
<form method="POST" action="{{ route('admin.reviews.store', $place) }}" class="cp-admin-card cp-admin-form" id="review-form">
    @csrf<input type="hidden" name="revision" value="{{ old('revision', $revision) }}">
    <h2>Quyết định kiểm duyệt</h2>
    <div class="cp-admin-field"><label for="decision">Kết quả</label><select id="decision" name="decision" required><option value="approve" @selected(old('decision') === 'approve')>Duyệt đề xuất</option><option value="reject" @selected(old('decision') === 'reject')>Từ chối đề xuất</option></select></div>
    <input type="hidden" name="is_public" value="0"><label class="cp-admin-check" id="publish-option"><input type="checkbox" name="is_public" value="1" @checked(old('is_public', true))><span><strong>Công khai sau khi duyệt</strong><small>Chỉ công khai khi danh mục còn hoạt động. Bỏ chọn để duyệt nhưng giữ ẩn.</small></span></label>
    <div class="cp-admin-field"><label for="reason">Lý do từ chối (bắt buộc khi từ chối)</label><textarea id="reason" name="reason" rows="4" maxlength="2000">{{ old('reason') }}</textarea><p>Lý do hiển thị trong trang đề xuất của người gửi; ghi rõ thông tin cần kiểm tra hoặc bổ sung.</p></div>
    <div class="cp-admin-form-actions"><button type="submit" class="cp-admin-btn">Lưu quyết định</button><a class="cp-admin-btn cp-admin-btn-light" href="{{ route('admin.reviews.index') }}">Quay lại hàng đợi</a></div>
</form>
@else
<a class="cp-admin-btn cp-admin-btn-light" href="{{ route('admin.reviews.index') }}">Quay lại hàng đợi</a>
@endif
@endsection
