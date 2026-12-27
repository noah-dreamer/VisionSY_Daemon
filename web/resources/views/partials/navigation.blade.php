@php
    $hero = request()->routeIs('home') && !empty($films);
    $library = request()->routeIs('media.*');
    $active = request()->routeIs('home') ? 0 : ($library ? 1 : 3);
    $destinations = [
        [route('home'), '首页', 'M3 10l9-7 9 7v11h-6v-7H9v7H3Z'],
        [route('media.index', ['view' => 'photos']), '素材库', 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z'],
        [route('home').'#guide', '关于', 'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M12 11v6M12 7v.4'],
        [route(auth()->check() ? 'dashboard' : 'login'), '我的', 'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21a8 7 0 0 1 16 0'],
    ];
@endphp
<header class="vs-top{{ $hero ? ' over-film' : '' }}" data-active="{{ $active }}">
    <a class="vs-brand" aria-label="VisionSY 首页" href="{{ route('home') }}">
        <img src="{{ asset('images/brand/logo.png') }}" alt="">
        <span class="nav-word"><x-wordmark/></span>
        <img class="nav-school" src="{{ asset('images/brand/ssyzx.png') }}" alt="湖北省武昌实验中学">
    </a>
    @if($hero)
        <div class="brand-flight" aria-hidden="true">
            <div class="brand-print"><x-wordmark/></div>
            <div class="brand-echo"><x-wordmark/></div>
        </div>
    @endif
    <nav aria-label="主导航" class="vs-tabs">
        <i aria-hidden="true" class="vs-drop"></i>
        @foreach(array_slice($destinations, 0, 3) as $i => [$url, $label])
            <a href="{{ $url }}" @if($active === $i) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <div class="vs-account">
        @auth
            <a href="{{ route('dashboard') }}">个人中心</a>
        @else
            <a href="{{ route('register') }}">注册</a>
            <a href="{{ route('login') }}">登录</a>
        @endauth
    </div>
</header>
<nav class="vs-dock{{ $hero ? ' over-film' : '' }}" aria-label="移动端导航">
    <i aria-hidden="true" class="vs-drop"></i>
    @foreach($destinations as $i => [$url, $label, $path])
        <a href="{{ $url }}" @if($active === $i) aria-current="page" @endif>
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="{{ $path }}"/></svg>
            {{ $i === 2 ? '关于' : $label }}
        </a>
    @endforeach
</nav>
