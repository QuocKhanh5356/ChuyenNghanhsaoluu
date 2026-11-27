<header class="cp-header">
    <div class="cp-container cp-nav">
        <a class="cp-horizontal-brand" href="{{ route('home') }}" aria-label="StartMap — Trang chủ"><img class="cp-brand-symbol" src="{{ asset('startmap-circle.svg') }}" alt="" width="44" height="44"><span class="cp-brand-name" aria-hidden="true"><img src="{{ asset('startmap-wordmark.png') }}" alt="" width="220" height="73"></span></a>
        <nav id="startmap-navigation" class="cp-nav-links" aria-label="Điều hướng chính">
            <a data-map-nav="home" href="{{ route('home') }}#explore" @class(['is-active' => request()->routeIs('home')]) @if(request()->routeIs('home')) aria-current="page" @endif>
                <span class="cp-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 22s8-7.2 8-14a8 8 0 1 0-16 0c0 6.8 8 14 8 14Z" fill="currentColor" stroke="none"/><circle cx="12" cy="8" r="2.7" fill="white" stroke="none"/></svg></span><span>Khám phá</span>
            </a>
            <a id="open-services" href="{{ route('home', ['services' => 1]) }}#explore" aria-label="Mở dịch vụ">
                <span class="cp-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg></span><span>Dịch vụ</span>
            </a>
            @unless(auth('web')->user()?->isAdmin() || request()->routeIs('admin.*'))
            <a data-map-nav="saved" href="{{ route('account.saved') }}" @class(['is-active' => request()->routeIs('account.saved')]) @if(request()->routeIs('account.saved')) aria-current="page" @endif>
                <span class="cp-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 3h12v18l-6-4-6 4V3Z"/></svg></span><span>Đã lưu</span>
            </a>
            <a data-map-nav="contributions" href="{{ route('proposals.index') }}" @class(['is-active' => request()->routeIs('proposals.*')]) @if(request()->routeIs('proposals.*')) aria-current="page" @endif>
                <span class="cp-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v10M7 12h10"/></svg></span><span>Đóng góp</span>
            </a>
            @endunless
            @if(auth('web')->user()?->isAdmin())
                <a href="{{ route('admin.reviews.index') }}" @class(['is-active' => request()->routeIs('admin.*')]) @if(request()->routeIs('admin.*')) aria-current="page" @endif>
                    <span class="cp-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 4 6v6c0 4.5 8 9 8 9s8-4.5 8-9V6l-8-3Z"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg></span><span>Quản lý</span>
                </a>
            @endif
        </nav>
        <button type="button" class="cp-rail-help" data-bs-toggle="modal" data-bs-target="#help-modal" aria-label="Trợ giúp">?<span>Trợ giúp</span></button>
        @auth('web')
        <a class="cp-profile-link cp-rail-account" href="{{ route('account.show') }}" aria-label="Mở tài khoản" title="Tài khoản" @if(request()->routeIs('account.show')) aria-current="page" @endif>
            <span class="cp-profile-avatar" aria-hidden="true">@if(auth('web')->user()->avatar_path)<img src="{{ route('account.avatar', ['v' => md5(auth('web')->user()->avatar_path)]) }}" alt="">@else{{ mb_substr(auth('web')->user()->name, 0, 1) }}@endif</span>
        </a>
        @endauth
        @guest('web')
        @unless(request()->routeIs('login', 'register', 'password.*'))
        <nav class="cp-account-nav" aria-label="Tài khoản">
                <a class="cp-account-link" href="{{ route('login') }}">Đăng nhập</a>
                <a class="cp-account-button" href="{{ route('register') }}">Đăng ký</a>
        </nav>
        @endunless
        @endguest
    </div>
</header>
