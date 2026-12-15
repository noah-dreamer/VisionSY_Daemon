<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', 'VisionSY 校园媒体资产管理系统 · 统一归档、分级取用、校园网激活。')">
    <link rel="icon" href="{{ asset('images/brand/favicon.ico') }}?v=1" sizes="any">
    <title>@yield('title', 'VisionSY · 校园媒体资产管理系统')</title>
    @include('partials.vite-react-preamble')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    {{-- 校园实景原图带 0.20 透明度；这里只做 alpha 还原，不引入外部资源。 --}}
    <svg aria-hidden="true" focusable="false" style="position:absolute;width:0;height:0;overflow:hidden">
        <defs>
            <filter id="campus-print">
                <feComponentTransfer>
                    <feFuncA type="linear" slope="4.9"/>
                </feComponentTransfer>
            </filter>
        </defs>
    </svg>

    <div class="auth-shell">
        {{-- 亮白表单面：移动端最先出现，桌面端位于左侧 --}}
        <main class="auth-main">
            <header class="auth-top">
                <a href="{{ route('home') }}" class="auth-brand">
                    <img src="{{ asset('images/brand/logo.png') }}" class="auth-brand-logo" alt="VisionSY">
                    <span class="auth-brand-text">
                        <span class="auth-brand-name">VisionSY</span>
                        <span class="auth-brand-sub">校园影像库</span>
                    </span>
                </a>

                <a href="{{ route('home') }}" class="auth-back">
                    返回首页
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 19.5 19.5 4.5M19.5 4.5H8.25M19.5 4.5v11.25"/>
                    </svg>
                </a>

                <img src="{{ asset('images/brand/ssyzx-dark.png') }}"
                     alt="湖北省武昌实验中学"
                     class="auth-mobile-mark">
            </header>

            <div class="auth-form-wrap">
                <div class="auth-panel">
                    @if (session('status'))
                        <div class="alert-success mb-6" role="status">
                            <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif
                    @yield('content')
                </div>
            </div>

            <footer class="auth-foot">
                <p>在校园网环境登录一次，即可完成账号激活。</p>
            </footer>
        </main>

        {{-- 电蓝画布：白边校园相纸错位叠影与取景角标 --}}
        <aside class="auth-visual hidden lg:flex" aria-label="校园影像">
            <div class="auth-aside-inner">
                <div class="auth-aside-top">
                    <a href="{{ route('home') }}" class="auth-aside-brand">
                        <span class="auth-aside-logo-tile">
                            <img src="{{ asset('images/brand/logo.png') }}" alt="VisionSY">
                        </span>
                        <span class="auth-aside-brand-text">
                            <strong>VisionSY</strong>
                            <small>校园影像库</small>
                        </span>
                    </a>
                </div>

                <div class="auth-stage">
                    <svg class="auth-corner auth-corner--tl" viewBox="0 0 44 44" fill="none" aria-hidden="true">
                        <path d="M2.5 28V10.5A8 8 0 0 1 10.5 2.5h17.5" stroke="currentColor" stroke-width="2.25" stroke-linecap="round"/>
                    </svg>
                    <svg class="auth-corner auth-corner--tr" viewBox="0 0 44 44" fill="none" aria-hidden="true">
                        <path d="M41.5 28V10.5a8 8 0 0 0-8-8H16" stroke="currentColor" stroke-width="2.25" stroke-linecap="round"/>
                    </svg>
                    <svg class="auth-corner auth-corner--bl" viewBox="0 0 44 44" fill="none" aria-hidden="true">
                        <path d="M2.5 16v17.5a8 8 0 0 0 8 8h17.5" stroke="currentColor" stroke-width="2.25" stroke-linecap="round"/>
                    </svg>
                    <svg class="auth-corner auth-corner--br" viewBox="0 0 44 44" fill="none" aria-hidden="true">
                        <path d="M41.5 16v17.5a8 8 0 0 1-8 8H16" stroke="currentColor" stroke-width="2.25" stroke-linecap="round"/>
                    </svg>

                    <div class="auth-print auth-print--back">
                        <div class="auth-print-media">
                            <img src="{{ asset('images/brand/background.webp') }}" alt="" class="auth-photo">
                        </div>
                    </div>

                    <div class="auth-print auth-print--front">
                        <div class="auth-print-media">
                            <img src="{{ asset('images/brand/background.webp') }}" alt="" class="auth-photo">
                        </div>
                    </div>
                </div>

                <div class="auth-aside-copy">
                    <h2 class="auth-title">把校园的光，<br>收进取景框。</h2>
                </div>

                <p class="auth-aside-foot">© {{ date('Y') }} VisionSY</p>
            </div>
        </aside>
    </div>
</body>
</html>
