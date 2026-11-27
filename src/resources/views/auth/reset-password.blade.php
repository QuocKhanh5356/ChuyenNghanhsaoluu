@extends('layouts.app')
@section('title', 'Đặt lại mật khẩu | StartMap')
@section('page', 'auth')
@push('styles')<meta name="referrer" content="no-referrer">@endpush
@section('content')
<div class="cp-auth-stage"><main class="cp-container cp-auth-shell cp-auth-modern" id="main-content">
    @include('auth.partials.intro')
    <section class="cp-auth-card" aria-labelledby="reset-title">
        <span class="cp-auth-kicker">KHÔI PHỤC TÀI KHOẢN</span><h2 id="reset-title">Đặt lại mật khẩu</h2><p class="cp-auth-description">Chọn mật khẩu mới có ít nhất 8 ký tự cho tài khoản của bạn.</p>
        @include('auth.partials.errors')
        <form method="POST" action="{{ route('password.update') }}" data-auth-form>
            @csrf<input type="hidden" name="token" value="{{ $token }}">
            <div class="cp-auth-field"><label for="email">Email</label><div class="cp-auth-input">@include('auth.partials.field-icon', ['icon' => 'email'])<input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" maxlength="254" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror></div>@error('email')<p class="cp-input-error" id="email-error">{{ $message }}</p>@enderror</div>
            <div class="cp-auth-field"><label for="password">Mật khẩu mới</label><div class="cp-password-field">@include('auth.partials.field-icon', ['icon' => 'password'])<input id="password" name="password" type="password" autocomplete="new-password" minlength="8" placeholder="Ít nhất 8 ký tự" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror><button type="button" class="cp-password-toggle" data-password-toggle="password" aria-controls="password" aria-pressed="false" hidden>Hiện</button></div>@error('password')<p class="cp-input-error" id="password-error">{{ $message }}</p>@enderror</div>
            <div class="cp-auth-field"><label for="password_confirmation">Nhập lại mật khẩu mới</label><div class="cp-password-field">@include('auth.partials.field-icon', ['icon' => 'password'])<input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" placeholder="Xác nhận mật khẩu mới" required><button type="button" class="cp-password-toggle" data-password-toggle="password_confirmation" aria-controls="password_confirmation" aria-pressed="false" hidden>Hiện</button></div></div>
            <button type="submit" class="cp-auth-submit" data-submit-label="Đang đặt lại mật khẩu…">Lưu mật khẩu mới</button><p data-auth-progress class="cp-auth-progress" role="status" hidden>Đang xử lý yêu cầu…</p>
        </form>
        <p class="cp-auth-switch"><a href="{{ route('password.request') }}">Yêu cầu liên kết mới</a> · <a href="{{ route('login') }}">Đăng nhập</a></p>
    </section>
</main></div>
@endsection
