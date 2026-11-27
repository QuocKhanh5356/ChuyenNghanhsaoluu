@extends('layouts.app')
@section('title', 'Tài khoản | StartMap')
@section('page', 'account')
@section('content')
<main class="cp-container cp-settings" id="main-content">
    <div class="cp-settings-heading"><div><h1>Tài khoản</h1></div></div>
    <section class="cp-settings-card" aria-label="Cài đặt tài khoản">
        <aside class="cp-settings-profile" aria-label="Hồ sơ của bạn">
            <div class="cp-settings-avatar-wrap">
                <div class="cp-settings-avatar" data-account-avatar aria-label="Ảnh đại diện">@if($user->avatar_path)<img src="{{ route('account.avatar', ['v' => md5($user->avatar_path)]) }}" alt="Ảnh đại diện của bạn">@else{{ mb_substr($user->name, 0, 1) }}@endif</div>
                <button type="button" class="cp-settings-camera" data-avatar-picker aria-label="Thay đổi ảnh đại diện"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h4l2-3h4l2 3h4a2 2 0 0 1 2 2v10H2V9a2 2 0 0 1 2-2Z"/><circle cx="12" cy="13" r="4"/></svg></button>
            </div>
            <div class="cp-settings-identity"><h2>{{ $user->name }}</h2><button type="button" class="cp-settings-avatar-button" data-avatar-picker>Đổi ảnh đại diện</button><input id="account-avatar" class="visually-hidden" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-feedback"><p id="avatar-feedback" role="status" hidden></p></div>
            <div class="cp-settings-signout"><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4H4v16h5M9 12h12m-5-5 5 5-5 5"/></svg>Đăng xuất</button></form></div>
        </aside>
        <div class="cp-settings-content">
        <h2>Thông tin tài khoản</h2>
        <details class="cp-settings-section cp-settings-email" open>
            <summary><span class="cp-settings-symbol" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m3 7 9 6 9-6"/></svg></span><span class="cp-settings-section-label"><strong>Email</strong><span>{{ $user->email }}</span></span><span class="cp-settings-edit">Thay đổi <span aria-hidden="true">›</span></span></summary>
            <div class="cp-settings-fields"><label for="account-current-email">Email hiện tại</label><input id="account-current-email" type="email" value="{{ $user->email }}" readonly autocomplete="off"><label for="account-email">Email mới</label><input id="account-email" type="email" autocomplete="off" maxlength="254" placeholder="Nhập địa chỉ email mới"><button type="button" class="cp-settings-save" disabled>Lưu email mới</button></div>
        </details>
        <details class="cp-settings-section">
            <summary><span class="cp-settings-symbol" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg></span><span class="cp-settings-section-label"><strong>Mật khẩu</strong><span class="cp-settings-masked" aria-label="Mật khẩu được bảo mật">••••••••</span></span><span class="cp-settings-edit">Thay đổi <span aria-hidden="true">›</span></span></summary>
            <div class="cp-settings-fields"><label for="account-current-password">Mật khẩu hiện tại</label><input id="account-current-password" type="password" autocomplete="off" placeholder="Nhập mật khẩu hiện tại"><label for="account-new-password">Mật khẩu mới</label><input id="account-new-password" type="password" autocomplete="off" minlength="8" placeholder="Ít nhất 8 ký tự"><label for="account-password-confirmation">Nhập lại mật khẩu mới</label><input id="account-password-confirmation" type="password" autocomplete="off" minlength="8" placeholder="Xác nhận mật khẩu mới"><button type="button" class="cp-settings-save" disabled>Lưu mật khẩu mới</button></div>
        </details>
        </div>
    </section>
</main>
@endsection
@push('modals')
<div class="modal fade" id="avatar-editor" tabindex="-1" aria-labelledby="avatar-editor-title" aria-hidden="true" data-upload-url="{{ route('account.avatar.update', [], false) }}">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content cp-avatar-editor">
        <div class="modal-header"><div><h2 id="avatar-editor-title">Chỉnh ảnh đại diện</h2><p>Kéo ảnh để chọn vị trí bạn muốn hiển thị.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
        <div class="modal-body"><fieldset id="avatar-controls">
            <div class="cp-avatar-crop"><canvas id="avatar-canvas" width="512" height="512" tabindex="0" role="img" aria-label="Vùng cắt ảnh. Kéo hoặc dùng phím mũi tên để di chuyển."></canvas><div class="cp-avatar-crop-mask" aria-hidden="true"></div></div>
            <div class="cp-avatar-range"><label for="avatar-zoom">Phóng to</label><output id="avatar-zoom-value" for="avatar-zoom">100%</output><input type="range" id="avatar-zoom" min="1" max="3" step="0.01" value="1"></div>
            <div class="cp-avatar-range"><label for="avatar-rotation">Góc xoay</label><output id="avatar-rotation-value" for="avatar-rotation">0°</output><input type="range" id="avatar-rotation" min="-180" max="180" step="1" value="0"></div>
            <div class="cp-avatar-tools"><button type="button" id="avatar-left">↶ Xoay trái</button><button type="button" id="avatar-right">↷ Xoay phải</button><button type="button" id="avatar-reset">Đặt lại</button></div>
        </fieldset><p id="avatar-editor-feedback" role="status" hidden></p></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button><button type="button" class="btn cp-btn-primary" id="avatar-save">Lưu ảnh đại diện</button></div>
    </div></div>
</div>
@endpush
