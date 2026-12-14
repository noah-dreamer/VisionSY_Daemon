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
<body class="min-h-screen bg-ink-50 text-ink-900">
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

    <div class="min-h-screen lg:grid lg:grid-cols-[minmax(0,0.92fr)_minmax(0,1.08fr)]">
        {{-- 左侧：校园实景与校名，桌面端保留完整的品牌影像面 --}}
        <aside class="auth-visual hidden lg:block">
            <img src="{{ asset('images/brand/background.webp') }}"
                 alt=""
                 class="auth-photo">
            <div class="auth-scrim" aria-hidden="true"></div>

            <div class="auth-aside-inner h-full">
                <a href="{{ route('home') }}" class="w-fit">
                    <x-brand dark sub="校园媒体资产管理系统" />
                </a>

                <div class="max-w-[29rem]">
                    <p class="edition-kicker edition-kicker--light">校园摄影年鉴 / Campus Photo Annual</p>
                    <h2 class="auth-title">校园影像档案</h2>
                    <p class="mt-5 max-w-[25rem] text-sm leading-[1.85] text-white/75">
                        统一归档校园照片、视频与设计素材。按账号权限浏览与取用，让每一次记录都有出处。
                    </p>

                    {{-- 校名白色原图，保持原始宽高比例 --}}
                    <img src="{{ asset('images/brand/ssyzx.png') }}"
                         alt="湖北省武昌实验中学 · HuBei Wuchang Experimental High School"
                         class="auth-school-mark">
                    <div class="auth-aside-rule" aria-hidden="true"></div>
                    <p class="font-meta text-[10px] uppercase leading-[1.9] tracking-[0.16em] text-white/65">
                        照片 · 视频 · 设计素材<br>
                        学校宣传部 · 校园影像档案
                    </p>
                </div>

                <p class="font-meta text-[10px] uppercase tracking-[0.16em] text-white/55">
                    © {{ date('Y') }} VisionSY
                </p>
            </div>
        </aside>

        {{-- 右侧：认证表单。窄屏时收起影像面，把注意力留给表单。 --}}
        <main class="flex min-h-screen flex-col">
            <div class="flex items-center justify-between gap-4 px-5 pt-5 sm:px-8 sm:pt-6 lg:px-12 lg:pt-8">
                <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-2.5 lg:hidden">
                    <img src="{{ asset('images/brand/logo.png') }}" class="h-9 w-9 object-contain" alt="VisionSY">
                    <span class="flex flex-col leading-none">
                        <span class="text-[15px] font-semibold tracking-tight text-ink-900">VisionSY</span>
                        <span class="mt-1 text-[10px] font-medium tracking-[0.08em] text-ink-500">校园影像档案</span>
                    </span>
                </a>

                <a href="{{ route('home') }}" class="ml-auto hidden min-h-11 items-center gap-2 text-sm font-medium text-ink-600 transition hover:text-ink-900 lg:inline-flex">
                    返回首页
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 19.5 19.5 4.5M19.5 4.5H8.25M19.5 4.5v11.25"/></svg>
                </a>

                <img src="{{ asset('images/brand/ssyzx-dark.png') }}"
                     alt="湖北省武昌实验中学"
                     class="auth-mobile-mark lg:hidden">
            </div>

            <div class="flex flex-1 items-center justify-center px-5 py-9 sm:px-8 sm:py-12 lg:px-12">
                <div class="w-full max-w-[26.5rem]">
                    @if (session('status'))
                        <div class="alert-success mb-6" role="status">
                            <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif
                    @yield('content')
                </div>
            </div>

            <div class="px-5 pb-5 sm:px-8 sm:pb-6 lg:px-12 lg:pb-8">
                <p class="text-center text-[11px] leading-relaxed text-ink-500 lg:text-left">
                    在校园网环境登录一次，即可完成账号激活。
                </p>
            </div>
        </main>
    </div>
</body>
</html>
