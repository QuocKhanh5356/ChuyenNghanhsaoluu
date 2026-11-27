@extends('admin.layout')
@section('title', ($place->exists ? 'Sửa địa điểm' : 'Thêm địa điểm').' | StartMap')
@section('page', 'admin-place-form')
@section('admin-title', $place->exists ? 'Chỉnh sửa địa điểm' : 'Thêm địa điểm mới')
@section('admin-actions')
<a href="{{ route('admin.categories.index', ['category_id' => $place->category_id]) }}" class="cp-admin-btn cp-admin-btn-light" data-place-back>← Quay lại</a>
@endsection
@section('admin-content')
@php
    $avatar = $place->images->firstWhere('sort_order', 0);
    $gallery = $place->images->filter(fn ($image) => $image->sort_order > 0);
@endphp
<form method="POST" action="{{ $place->exists ? route('admin.places.update', $place) : route('admin.places.store') }}" enctype="multipart/form-data" id="admin-place-form" class="cp-place-editor" data-place-editor>
    @csrf
    <input type="hidden" name="return_to" value="{{ old('return_to', $returnUrl ?? route('admin.categories.index', ['category_id' => $place->category_id], false)) }}">
    @if ($place->exists)
        @method('PUT')
        <input type="hidden" name="revision" value="{{ old('revision', $revision) }}">
        <input type="hidden" name="image_revision" value="{{ $imageRevision }}">
    @endif
    <input type="hidden" name="photo_editor" value="1">
    <section class="cp-admin-card cp-place-information">
        <h2>Thông tin địa điểm</h2>
        <div class="cp-admin-form-grid">
            <div class="cp-admin-field cp-admin-span"><label for="name">Tên địa điểm <span>*</span></label><input id="name" name="name" value="{{ old('name', $place->name) }}" minlength="2" maxlength="200" required placeholder="Nhập tên địa điểm"></div>
            <div class="cp-admin-field"><label for="address">Địa chỉ <span>*</span></label><input id="address" name="address" value="{{ old('address', $place->address) }}" maxlength="500" required placeholder="Số nhà, tên đường"></div>
            <div class="cp-admin-field">
                @if ($place->exists)
                    <span class="cp-place-service-label">Dịch vụ</span>
                    <input type="hidden" name="category_id" value="{{ $place->category_id }}">
                    <div class="cp-place-service-name"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h7l11 11-7 7L3 10V3Z"/><circle cx="7.5" cy="7.5" r="1"/></svg>{{ $categories->firstWhere('id', $place->category_id)?->name }}</div>
                @else
                <label for="category_id">Dịch vụ</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Chọn dịch vụ</option>
                    @foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) ($place->exists ? $place->category_id : old('category_id', $place->category_id)) === (string) $category->id)>{{ $category->name }}{{ $category->is_active ? '' : ' — đã tắt' }}</option>@endforeach
                </select>
                @endif
            </div>
            <div class="cp-admin-field"><label for="phone">Số điện thoại</label><input type="tel" id="phone" name="phone" inputmode="tel" autocomplete="tel" maxlength="30" value="{{ old('phone', $place->thong_tin_bo_sung['phone'] ?? '') }}" placeholder="Nhập số điện thoại"></div>
        </div>
        <section class="cp-place-gallery" aria-labelledby="gallery-title">
            <h2 id="gallery-title">Ảnh bổ sung</h2><p>Hiển thị trong hồ sơ địa điểm · Tối đa 3 ảnh</p>
            <div class="cp-place-gallery-grid">
                @foreach ($gallery as $photo)
                <div class="cp-place-gallery-item" data-existing-photo>
                    <img src="{{ route('place-images.show', $photo) }}" alt="Ảnh bổ sung của {{ $place->name }}" width="150" height="150">
                    <label class="cp-place-remove"><input type="checkbox" name="remove_images[]" value="{{ $photo->id }}" @checked(in_array($photo->id, old('remove_images', [])))> Bỏ ảnh</label>
                    <button type="button" class="cp-place-crop-link" data-crop-existing>Chỉnh góc</button>
                </div>
                @endforeach
                <div class="cp-place-new-photos" data-new-photos></div>
                <label class="cp-place-upload" for="supplemental-photos"><span aria-hidden="true">＋</span>Thêm ảnh</label>
            </div>
            <input id="supplemental-photos" class="visually-hidden" type="file" accept="image/jpeg,image/png,image/webp" multiple data-gallery-picker>
            <input type="file" name="images[]" multiple hidden data-gallery-files>
        </section>
        <section class="cp-place-map-section">
            <div class="cp-admin-map-heading"><div><h2>Vị trí trên bản đồ <span>*</span></h2><p>Nhấn hoặc kéo ghim để chọn vị trí.</p></div><button class="cp-admin-btn cp-admin-btn-light" id="choose-map-center" type="button" hidden>Chọn tâm bản đồ</button></div>
            <input type="hidden" name="latitude" id="admin-latitude" value="{{ old('latitude', $place->exists ? $place->latitude : '') }}">
            <input type="hidden" name="longitude" id="admin-longitude" value="{{ old('longitude', $place->exists ? $place->longitude : '') }}">
            <div id="admin-map-warning" class="cp-map-warning" role="status" hidden>Bản đồ chưa tải được. Kiểm tra kết nối trước khi chọn vị trí.</div>
            <div id="admin-place-map" aria-label="Chọn vị trí địa điểm" tabindex="0"></div>
            <p id="admin-location-status" class="cp-admin-map-status" role="status">Đang chuẩn bị bản đồ…</p>
            <noscript><p class="cp-form-errors">Bật JavaScript để chọn vị trí và chỉnh ảnh.</p></noscript>
        </section>
    </section>
    <div class="cp-place-editor-side">
        <section id="place-photos" class="cp-admin-card cp-place-avatar-card">
            <h2>Ảnh đại diện</h2>
            <div class="cp-place-avatar-preview" data-avatar-preview>
                @if ($avatar)<img src="{{ route('place-images.show', $avatar) }}" alt="Ảnh đại diện {{ $place->name }}" width="200" height="200">@else<span>Chưa có ảnh</span>@endif
            </div>
            <div class="cp-place-avatar-actions"><label class="cp-admin-btn cp-admin-btn-light" for="place-avatar-picker">Đổi ảnh</label><button type="button" class="cp-admin-btn cp-admin-btn-light" data-crop-avatar @disabled(!$avatar)>Chỉnh góc</button></div>
            <input id="place-avatar-picker" type="file" accept="image/jpeg,image/png,image/webp" class="visually-hidden" data-avatar-picker>
            <input type="file" name="avatar" hidden data-avatar-file>
        </section>
        <section class="cp-admin-card cp-place-display">
            <h2>Hiển thị</h2><input type="hidden" name="is_public" value="0">
            <label class="cp-place-public"><span>Công khai địa điểm</span><input role="switch" type="checkbox" name="is_public" value="1" @checked((!$place->exists || $place->status === 'approved') && old('is_public', $place->is_public)) @disabled($place->exists && $place->status !== 'approved')></label>
        </section>
        <div class="cp-place-save-bar cp-place-side-save"><a href="{{ route('admin.categories.index', ['category_id' => $place->category_id]) }}" class="cp-admin-btn cp-admin-btn-light" data-place-back>Hủy</a><button type="submit" class="cp-admin-btn">{{ $place->exists ? 'Lưu thay đổi' : 'Thêm địa điểm' }}</button></div>
        <p class="cp-place-photo-feedback" role="status" data-photo-feedback></p>
    </div>
</form>
@include('admin.partials.image-crop')
@endsection
