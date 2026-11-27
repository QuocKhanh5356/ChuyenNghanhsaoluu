@extends('layouts.app')
@section('title', 'Đăng nhập | StartMap')
@section('page', 'auth')

@section('content')
<div class="cp-auth-stage"><main class="cp-container cp-auth-shell cp-auth-modern" id="main-content">
    @include('auth.partials.intro', ['showExploreLink' => false])
    <section class="cp-auth-card" aria-labelledby="login-title">
        <h2 id="login-title">Đăng nhập</h2>
        @include('auth.partials.errors')
        <form method="POST" action="{{ route('login.store') }}" data-auth-form>
            @csrf
            <div class="cp-auth-field">
                <label for="email">Email</label>
                <div class="cp-auth-input">
                    @include('auth.partials.field-icon', ['icon' => 'email'])
                    <input id="email" name="email" type="email" placeholder="Nhập địa chỉ email" value="{{ old('email') }}"
                        autocomplete="username" inputmode="email" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="next"
                        maxlength="254" required autofocus @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                </div>
                @error('email')<p class="cp-input-error" id="email-error">{{ $message }}</p>@enderror
            </div>
            <div class="cp-auth-field">
                <label for="password">Mật khẩu</label>
                <div class="cp-password-field">@include('auth.partials.field-icon', ['icon' => 'password'])
                    <input id="password" name="password" type="password" placeholder="Nhập mật khẩu" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    <button type="button" class="cp-password-toggle" data-password-toggle="password" aria-controls="password" aria-pressed="false" hidden>Hiện</button>
                </div>
                @error('password')<p class="cp-input-error" id="password-error">{{ $message }}</p>@enderror
            </div>
            <a class="cp-auth-forgot" href="{{ route('password.request') }}">Quên mật khẩu?</a>
            <button class="cp-auth-submit" type="submit" data-submit-label="Đang đăng nhập…">Đăng nhập</button>
            <p class="cp-auth-progress" role="status" data-auth-progress hidden>Đang xử lý yêu cầu…</p>
        </form>
        <p class="cp-auth-switch">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký ngay</a></p>
    </section>
</main></div>
@endsection
