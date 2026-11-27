@extends('layouts.app')
@section('title', 'Không có quyền truy cập | StartMap')
@section('content')
<main class="cp-container cp-account-main" id="main-content">
    <section class="cp-account-card">
        <span class="cp-auth-kicker">403 · KHÔNG CÓ QUYỀN TRUY CẬP</span>
        <h1>Trang này dành cho quản trị viên.</h1>
        <p>Bạn có thể tiếp tục khám phá địa điểm hoặc quay về tài khoản của mình.</p>
        <div class="cp-account-actions">
            <a class="cp-account-button" href="{{ route('home') }}">Về trang chủ</a>
            @auth('web')<a class="cp-account-link" href="{{ route('account.show') }}">Tài khoản của tôi →</a>@endauth
        </div>
    </section>
</main>
@endsection
