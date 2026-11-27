<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('startmap-circle.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('startmap-avatar.png') }}">
    <title>@yield('title', 'StartMap')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="cp-shell" data-page="@yield('page', '')" data-can-manage="{{ auth('web')->user()?->isAdmin() ? 'true' : 'false' }}">
    @include('partials.header')

    @if (session('status'))
        <div class="cp-container cp-flash" role="status">{{ session('status') }}</div>
    @endif

    @yield('content')

    @include('partials.footer')
    @include('partials.help-modal')
    @stack('modals')
    @stack('scripts')
</body>
</html>
