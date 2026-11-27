@extends('layouts.app')
@section('title', 'Phiên đã hết hạn | StartMap')
@section('content')
<main class="cp-container cp-account-main" id="main-content">
    <section class="cp-account-card">
        <span class="cp-auth-kicker">419 · PHIÊN ĐÃ HẾT HẠN</span>
        <h1>Vui lòng mở lại biểu mẫu.</h1>
        <p>Phiên làm việc hoặc mã bảo vệ biểu mẫu không còn hợp lệ. Mở lại trang đăng nhập hoặc đăng ký rồi thử lại.</p>
        <div class="cp-account-actions">
            <a class="cp-account-button" href="{{ route('login') }}">Mở trang đăng nhập</a>
            <a class="cp-account-link" href="{{ route('register') }}">Mở trang đăng ký →</a>
        </div>
    </section>
</main>
@endsection
