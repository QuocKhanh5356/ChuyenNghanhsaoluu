@extends('layouts.app')
@section('title', 'Vui lòng thử lại sau | StartMap')
@section('content')
<main class="cp-container cp-account-main" id="main-content">
    <section class="cp-account-card">
        <span class="cp-auth-kicker">429 · QUÁ NHIỀU YÊU CẦU</span>
        <h1>Vui lòng đợi một chút.</h1>
        <p>Bạn đã gửi nhiều yêu cầu trong thời gian ngắn. Hãy đợi khoảng một phút rồi mở lại biểu mẫu.</p>
        <a class="cp-account-button" href="{{ route('home') }}">Về trang chủ</a>
    </section>
</main>
@endsection
