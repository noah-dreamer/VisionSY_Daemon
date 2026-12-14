@extends('layouts.app')

@section('title', '校园影像档案 · VisionSY')
@section('description', 'VisionSY 校园影像档案：统一归档校园照片、视频与设计素材，按活动、署名、地点与标签检索，按账号权限浏览与取用。')
@section('over-hero', '1')

@section('content')
    {{-- ============================ 全出血摄影封面 ============================ --}}
    <section class="edition-hero" data-nav-tone="dark" aria-labelledby="hero-title">
        <img src="{{ asset('images/brand/background.webp') }}"
             alt="湖北省武昌实验中学校园实景"
             class="edition-hero-photo"
             fetchpriority="high">
        <div class="edition-hero-scrim" aria-hidden="true"></div>

        <div class="edition-hero-inner">
            <div class="edition-hero-top">
                <p class="edition-kicker edition-kicker--light">校园摄影年鉴 / Campus Photo Annual</p>
                <p class="edition-folio hidden lg:block">{{ date('Y') }} · Campus Image Archive</p>
            </div>

            <div class="edition-hero-main">
                <div>
                    <h1 id="hero-title" class="edition-hero-title">校园影像档案</h1>
                    <p class="edition-hero-sub">
                        记录校园里真实发生的光景。照片、视频与设计素材在此统一归档，按活动、署名与地点即可检索。
                    </p>

                    {{-- 首屏检索：GET 直达媒体库照片视图 --}}
                    <form method="GET" action="{{ route('media.index') }}" role="search" class="edition-search">
                        <input type="hidden" name="view" value="photos">
                        <div class="edition-search-field">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <circle cx="10.5" cy="10.5" r="6.25"/>
                                <path stroke-linecap="round" d="m15 15 4.25 4.25"/>
                            </svg>
                            <label for="hero-search" class="sr-only">搜索媒体库</label>
                            <input
                                id="hero-search"
                                type="search"
                                name="q"
                                class="edition-search-input"
                                placeholder="搜索活动、署名或地点"
                                autocomplete="off"
                                enterkeyhint="search"
                                aria-describedby="hero-search-hint"
                            >
                        </div>
                        <button type="submit" class="edition-search-button">
                            检索
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-5.5-5.5L19 12l-5.5 5.5"/>
                            </svg>
                        </button>
                    </form>
                    <p id="hero-search-hint" class="edition-search-hint">
                        支持活动名称、署名、地点与标签 · 检索结果直达媒体库
                    </p>
                </div>

                <div class="edition-hero-caption">
                    <img src="{{ asset('images/brand/ssyzx.png') }}"
                         alt="湖北省武昌实验中学 · HuBei Wuchang Experimental High School">
                    <p>
                        校园实景 / 校园广场<br>
                        学校宣传部 · 影像档案
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================ 馆藏入口 ============================ --}}
    <section id="browse" class="bg-ink-50" data-nav-tone="light" aria-labelledby="browse-title">
        <div class="shell py-16 sm:py-20 lg:py-24">
            <div class="grid gap-10 lg:grid-cols-[minmax(0,0.78fr)_minmax(0,1.22fr)] lg:gap-20 xl:gap-24">
                <div class="lg:sticky lg:top-28 lg:self-start">
                    <p class="edition-kicker">馆藏入口 / Collection</p>
                    <h2 id="browse-title" class="edition-section-title">从哪里开始</h2>
                    <p class="edition-copy">
                        按图库、照片或视频进入媒体库。所有素材使用同一套归档信息与权限规则，不另设入口。
                    </p>
                    @guest
                        <p class="mt-6 max-w-sm text-xs leading-[1.8] text-ink-500">
                            访客可浏览缩略图；登录后按账号权限查看预览与下载素材。
                            <a href="{{ route('login') }}" class="font-semibold text-brand-700 underline decoration-ink-300 underline-offset-4 transition hover:text-brand-800">登录</a>
                        </p>
                    @endguest
                </div>

                @php
                    $entries = [
                        [
                            'no' => '01',
                            'title' => '浏览图库',
                            'note' => '按主题查看已发布图库，先看整体，再定位具体活动。',
                            'href' => route('media.index', ['view' => 'galleries']),
                            'icon' => 'gallery',
                        ],
                        [
                            'no' => '02',
                            'title' => '照片',
                            'note' => '检索全部照片素材，可按活动、署名、地点或拍摄日期查找。',
                            'href' => route('media.index', ['view' => 'photos', 'type' => 'image']),
                            'icon' => 'photo',
                        ],
                        [
                            'no' => '03',
                            'title' => '视频',
                            'note' => '浏览视频与动态影像记录，按账号权限预览与下载。',
                            'href' => route('media.index', ['view' => 'photos', 'type' => 'video']),
                            'icon' => 'video',
                        ],
                    ];
                @endphp

                <nav class="edition-index-list" aria-label="媒体库分类入口">
                    @foreach ($entries as $entry)
                        <a href="{{ $entry['href'] }}" class="edition-index-link">
                            <span class="edition-index-no">{{ $entry['no'] }}</span>
                            <span class="edition-index-icon" aria-hidden="true">
                                @if ($entry['icon'] === 'gallery')
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.4">
                                        <rect x="3.5" y="4.5" width="7" height="6.25" rx=".5"/>
                                        <rect x="13.5" y="4.5" width="7" height="6.25" rx=".5"/>
                                        <rect x="3.5" y="13.25" width="17" height="6.25" rx=".5"/>
                                        <path stroke-linecap="round" d="M8.75 15.5h5.5"/>
                                    </svg>
                                @elseif ($entry['icon'] === 'photo')
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.5 8.25h3l1.25-2h8.5l1.25 2h3v10.25h-17V8.25Z"/>
                                        <circle cx="12" cy="13" r="3.25"/>
                                        <path stroke-linecap="round" d="M7.25 10.75h.01"/>
                                    </svg>
                                @else
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.4">
                                        <rect x="3.5" y="5" width="17" height="14" rx=".5"/>
                                        <path stroke-linecap="round" d="M7 5v14M17 5v14"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m10.25 9.25 4.25 2.75-4.25 2.75v-5.5Z"/>
                                    </svg>
                                @endif
                            </span>
                            <span>
                                <span class="edition-index-title block">{{ $entry['title'] }}</span>
                                <span class="edition-index-note block">{{ $entry['note'] }}</span>
                            </span>
                            <span class="edition-index-arrow" aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.5 17.5 17.5 6.5M9 6.5h8.5V15"/>
                                </svg>
                            </span>
                        </a>
                    @endforeach
                </nav>
            </div>
        </div>
    </section>

    {{-- ============================ 使用指南 ============================ --}}
    <section id="guide" class="border-y border-ink-200 bg-white" data-nav-tone="light" aria-labelledby="guide-title">
        <div class="shell py-16 sm:py-20 lg:py-24">
            <div class="grid gap-10 lg:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)] lg:gap-20">
                <div>
                    <p class="edition-kicker">使用指南 / Guide</p>
                    <h2 id="guide-title" class="edition-section-title">把账号接通，<br class="hidden sm:block">就能开始检索</h2>
                    <p class="edition-copy max-w-md">
                        账号用于确认校内身份，下载权限按账号分级。注册、验证与激活都在站内完成，不需要再记第二套密码。
                    </p>
                    <a href="{{ route('media.index') }}" class="edition-text-link mt-7">
                        打开媒体库
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-5.5-5.5L19 12l-5.5 5.5"/>
                        </svg>
                    </a>
                </div>

                @php
                    $steps = [
                        ['title' => '注册并验证邮箱', 'copy' => '使用邮箱创建账号，输入邮件中的 6 位验证码完成验证。'],
                        ['title' => '连接校园网激活', 'copy' => '在校园网环境登录一次，系统识别校内网络后完成校园网激活；激活确认校内身份，不直接开放高清下载。'],
                        ['title' => '检索与分级下载', 'copy' => '按活动、署名、地点或标签查找；登录后按账号权限查看预览，原图与高清文件分级下载。'],
                    ];
                @endphp

                <ol class="edition-guide-list">
                    @foreach ($steps as $index => $step)
                        <li class="edition-guide-step">
                            <span class="edition-guide-no">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <div>
                                <h3 class="edition-guide-title">{{ $step['title'] }}</h3>
                                <p class="edition-guide-copy">{{ $step['copy'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>
@endsection
