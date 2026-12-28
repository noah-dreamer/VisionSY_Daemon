<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', '湖北省武昌实验中学 · VisionSY 校园媒体库')">
    <link rel="icon" href="{{ asset('images/brand/favicon.ico') }}?v=1" sizes="any">
    <title>@yield('title', 'VisionSY')</title>
    @include('partials.vite-react-preamble')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="vs-auth">
    {{-- 原图含 20% 的透明度通道，在展示时还原。 --}}
    <svg aria-hidden="true" focusable="false" width="0" height="0" class="absolute">
        <defs>
            <filter id="campus-print">
                <feComponentTransfer>
                    <feFuncA type="linear" slope="4.9"/>
                </feComponentTransfer>
            </filter>
        </defs>
    </svg>
    <aside class="auth-campus">
        <img class="auth-photo" src="{{ asset('images/brand/background.webp') }}" alt="">
        <img class="auth-signature" src="{{ asset('images/brand/ssyzx.png') }}" alt="湖北省武昌实验中学">
    </aside>
    <main class="auth-main">
        <header class="auth-head">
            <a class="auth-brand" href="{{ route('home') }}">
                <img src="{{ asset('images/brand/logo.png') }}" width="34" height="34" alt="">
                VisionSY
            </a>
            <a class="account-link" href="{{ route('home') }}">返回首页</a>
        </header>
        <div class="auth-content">
            <h1 class="account-title">@yield('heading')</h1>
            @hasSection('intro')
                <p class="account-note">@yield('intro')</p>
            @endif
            @if (session('status'))
                <p class="auth-notice" role="status">{{ session('status') }}</p>
            @endif
            @yield('content')
        </div>
    </main>
</body>
</html>
