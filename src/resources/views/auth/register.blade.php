@extends('layouts.app')
@section('title', 'Đăng ký | StartMap')
@section('page', 'auth')

@section('content')
<div class="cp-auth-stage"><main class="cp-container cp-auth-shell cp-auth-modern cp-auth-register" id="main-content">
    @include('auth.partials.intro', ['showExploreLink' => false])
    <section class="cp-auth-card" aria-labelledby="register-title">
        <h2 id="register-title">Tạo tài khoản</h2>
        @include('auth.partials.errors')
        <form method="POST" action="{{ route('register.store') }}" data-auth-form>
            @csrf
            <div class="cp-auth-field">
                <label for="name">Họ tên</label>
                <input id="name" name="name" type="text" placeholder="Nhập họ tên của bạn" value="{{ old('name') }}" autocomplete="name" minlength="2" maxlength="100" required autofocus @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name')<p class="cp-input-error" id="name-error">{{ $message }}</p>@enderror
            </div>
            <div class="cp-auth-field">
                <label for="email">Email</label>
                <div class="cp-auth-input">@include('auth.partials.field-icon', ['icon' => 'email'])<input id="email" name="email" type="email" placeholder="Nhập địa chỉ email" value="{{ old('email') }}" autocomplete="username" inputmode="email" maxlength="254" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror></div>
                @error('email')<p class="cp-input-error" id="email-error">{{ $message }}</p>@enderror
            </div>
            <div class="cp-auth-field">
                <label for="password">Mật khẩu</label>
                <div class="cp-password-field">@include('auth.partials.field-icon', ['icon' => 'password'])
                    <input id="password" name="password" type="password" placeholder="Ít nhất 8 ký tự" autocomplete="new-password" minlength="8" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    <button type="button" class="cp-password-toggle" data-password-toggle="password" aria-controls="password" aria-pressed="false" hidden>Hiện</button>
                </div>
                @error('password')<p class="cp-input-error" id="password-error">{{ $message }}</p>@enderror
            </div>
            <div class="cp-auth-field">
                <label for="password_confirmation">Nhập lại mật khẩu</label>
                <div class="cp-password-field">@include('auth.partials.field-icon', ['icon' => 'password'])
                    <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Nhập lại mật khẩu" autocomplete="new-password" minlength="8" required @error('password_confirmation') aria-invalid="true" aria-describedby="confirmation-error" @enderror>
                    <button type="button" class="cp-password-toggle" data-password-toggle="password_confirmation" aria-controls="password_confirmation" aria-pressed="false" hidden>Hiện</button>
                </div>
                @error('password_confirmation')<p class="cp-input-error" id="confirmation-error">{{ $message }}</p>@enderror
            </div>
            <button class="cp-auth-submit" type="submit" data-submit-label="Đang tạo tài khoản…">Tạo tài khoản</button>
            <p class="cp-auth-progress" role="status" data-auth-progress hidden>Đang xử lý yêu cầu…</p>
        </form>
        <p class="cp-auth-switch">Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a></p>
    </section>
</main></div>
@endsection
