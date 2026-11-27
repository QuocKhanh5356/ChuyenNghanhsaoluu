@extends('layouts.app')
@section('page', 'proposal')
@section('content')
<main class="cp-container cp-admin cp-proposals" id="main-content">
    @unless(View::hasSection('compact-proposal'))
    <div class="cp-admin-topline"><span>ĐÓNG GÓP CHO CỘNG ĐỒNG</span><a href="{{ route('home') }}#explore">Khám phá địa điểm ↗</a></div>
    <div class="cp-admin-heading"><div><h1>@yield('proposal-title')</h1><p>@yield('proposal-description')</p></div><a class="cp-admin-btn cp-admin-btn-light" href="{{ route('proposals.index') }}">Đóng góp của tôi</a></div>
    @endunless
    @include('auth.partials.errors')
    @yield('proposal-content')
</main>
@endsection
