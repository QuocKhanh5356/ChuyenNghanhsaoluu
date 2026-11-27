@extends('admin.layout')
@section('title', ($category->exists ? 'Sửa dịch vụ' : 'Thêm dịch vụ').' | StartMap')
@section('page', 'admin-category-form')
@section('admin-title', $category->exists ? 'Chỉnh sửa dịch vụ' : 'Thêm dịch vụ')
@section('admin-actions')
<a class="cp-admin-btn cp-admin-btn-light" href="{{ route('admin.categories.index') }}">← Quay lại</a>
@endsection
@section('admin-content')
<form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" enctype="multipart/form-data" class="cp-place-editor cp-category-editor" data-place-editor>
    @csrf
    @if ($category->exists)
        @method('PUT')
        <input type="hidden" name="revision" value="{{ old('revision', $revision) }}">
    @endif
    <section class="cp-admin-card cp-category-information">
        <h2>Thông tin dịch vụ</h2>
        <div class="cp-admin-field"><label for="name">Tên dịch vụ <span>*</span></label><input id="name" name="name" value="{{ old('name', $category->name) }}" minlength="2" maxlength="100" placeholder="Nhập tên dịch vụ" required autofocus></div>
        <div class="cp-admin-field"><label for="slug">Mã dịch vụ</label><input id="slug" name="slug" value="{{ old('slug', $category->slug) }}" maxlength="120" placeholder="Tự tạo từ tên nếu để trống"><p>Ví dụ: khach-san</p></div>
        <div class="cp-category-sync-note"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5M6 7a7 7 0 0 1 12-2l2 2M4 17l2 2a7 7 0 0 0 12-2"/></svg><span>Ảnh đại diện dùng chung trong Quản lý và Dịch vụ.</span></div>
    </section>
    <section class="cp-admin-card cp-place-avatar-card">
        <h2>Ảnh đại diện dịch vụ</h2>
        <div class="cp-place-avatar-preview" data-avatar-preview>
            @if ($category->imageUrl())
                <img src="{{ $category->imageUrl() }}" alt="Ảnh đại diện {{ $category->name }}" width="180" height="180">
            @else
                <span class="cp-category-avatar-default" data-service-slug="{{ $category->slug ?? 'other' }}" data-service-name="{{ $category->name ?? 'Dịch vụ mới' }}" aria-hidden="true"></span>
            @endif
        </div>
        <div class="cp-place-avatar-actions"><label class="cp-admin-btn cp-admin-btn-light" for="service-avatar-picker">{{ $category->imageUrl() ? 'Đổi ảnh' : 'Chọn ảnh' }}</label><button type="button" class="cp-admin-btn cp-admin-btn-light" data-crop-avatar @disabled(!$category->imageUrl())>Chỉnh góc</button></div>
        <input id="service-avatar-picker" type="file" accept="image/jpeg,image/png,image/webp" class="visually-hidden" data-avatar-picker>
        <input type="file" name="avatar" hidden data-avatar-file>
        <p class="cp-place-photo-feedback" role="status" data-photo-feedback></p>
    </section>
    <div class="cp-place-save-bar"><a class="cp-admin-btn cp-admin-btn-light" href="{{ route('admin.categories.index') }}">Hủy</a><button type="submit" class="cp-admin-btn">{{ $category->exists ? 'Lưu thay đổi' : 'Thêm dịch vụ' }}</button></div>
</form>
@include('admin.partials.image-crop')
@endsection
