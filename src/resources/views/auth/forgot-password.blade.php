@extends('layouts.app')
@section('title', 'Quên mật khẩu | StartMap')
@section('page', 'auth')
@section('content')
<div class="cp-auth-stage"><main class="cp-container cp-auth-shell cp-auth-modern" id="main-content">
    @include('auth.partials.intro', ['showExploreLink' => false])
    <section class="cp-auth-card" aria-labelledby="forgot-title">
        <h2 id="forgot-title">Quên mật khẩu?</h2>
        <p class="cp-auth-description">Nhập email để nhận liên kết đặt lại mật khẩu.</p>
        @include('auth.partials.errors')
        <form method="POST" action="{{ route('password.email') }}" data-auth-form>
            @csrf
            <div class="cp-auth-field"><label for="email">Email</label><div class="cp-auth-input">@include('auth.partials.field-icon', ['icon' => 'email'])<input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="254" placeholder="Nhập địa chỉ email" required autofocus @error('email') aria-invalid="true" aria-describedby="email-error" @enderror></div>@error('email')<p class="cp-input-error" id="email-error">{{ $message }}</p>@enderror</div>
            <button class="cp-auth-submit" type="submit" data-submit-label="Đang gửi yêu cầu…">Gửi liên kết đặt lại mật khẩu</button><p data-auth-progress class="cp-auth-progress" role="status" hidden>Đang xử lý yêu cầu…</p>
        </form>
        <p class="cp-auth-switch"><a href="{{ route('login') }}">← Quay lại đăng nhập</a></p>
    </section>
</main></div>
@endsection
