@extends('layouts.app')

@section('title', '校园影像档案 · VisionSY')
@section('description', 'VisionSY 校园影像档案：统一归档校园照片、视频与设计素材，按活动、署名、地点与标签检索，按账号权限浏览与取用。')

@section('content')
    {{-- ============================ 首屏取景：校园实景主画面 ============================ --}}
    <section class="edition-hero" data-nav-tone="light" aria-labelledby="hero-title">
        <div class="shell edition-hero-shell">
            <div class="edition-hero-frame">
                <img src="{{ asset('images/brand/background.webp') }}"
                     alt="湖北省武昌实验中学校园实景"
                     class="edition-hero-photo"
                     fetchpriority="high">
                <div class="edition-hero-shade" aria-hidden="true"></div>

                {{-- 自绘取景框四角：入场时从外侧向画面收束 --}}
                <svg class="edition-corner edition-corner--tl" viewBox="0 0 44 44" fill="none" aria-hidden="true">
                    <path d="M2.5 28V10.5A8 8 0 0 1 10.5 2.5h17.5" stroke="currentColor" stroke-width="2.25" stroke-linecap="round"/>
                </svg>
                <svg class="edition-corner edition-corner--tr" viewBox="0 0 44 44" fill="none" aria-hidden="true">
                    <path d="M41.5 28V10.5a8 8 0 0 0-8-8H16" stroke="currentColor" stroke-width="2.25" stroke-linecap="round"/>
                </svg>
                <svg class="edition-corner edition-corner--bl" viewBox="0 0 44 44" fill="none" aria-hidden="true">
                    <path d="M2.5 16v17.5a8 8 0 0 0 8 8h17.5" stroke="currentColor" stroke-width="2.25" stroke-linecap="round"/>
                </svg>
                <svg class="edition-corner edition-corner--br" viewBox="0 0 44 44" fill="none" aria-hidden="true">
                    <path d="M41.5 16v17.5a8 8 0 0 1-8 8H16" stroke="currentColor" stroke-width="2.25" stroke-linecap="round"/>
                </svg>

                {{-- 镜头对焦标记：点出校园主体 --}}
                <div class="edition-reticle" aria-hidden="true">
                    <svg viewBox="0 0 48 48" fill="none">
                        <circle cx="24" cy="24" r="11" stroke="currentColor" stroke-width="1.5"/>
                        <path d="M24 4v9M24 35v9M4 24h9M35 24h9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <circle cx="24" cy="24" r="2" fill="#d5fc64"/>
                    </svg>
                </div>

                <div class="edition-hero-copy">
                    <h1 id="hero-title" class="edition-hero-title">校园影像库</h1>

                    {{-- 首屏检索：GET 直达媒体库照片视图 --}}
                    <form method="GET" action="{{ route('media.index') }}" role="search" class="edition-search">
                        <input type="hidden" name="view" value="photos">
                        <div class="edition-search-field">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <circle cx="10.5" cy="10.5" r="6.25"/>
                                <path stroke-linecap="round" d="m15 15 4.25 4.25"/>
                            </svg>
                            <label for="hero-search" class="sr-only">搜索媒体库</label>
                            <input
                                id="hero-search"
                                type="search"
                                name="q"
                                class="edition-search-input"
                                placeholder="搜运动会或摄影者"
                                autocomplete="off"
                                enterkeyhint="search"
                            >
                        </div>
                        <button type="submit" class="edition-search-button" aria-label="搜索媒体库">
                            <span class="edition-search-button-label">检索</span>
                            <svg class="edition-search-button-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-5.5-5.5L19 12l-5.5 5.5"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================ 三张丝网版画式入口 ============================ --}}
    <section id="browse" class="edition-browse" data-nav-tone="light" aria-label="媒体库入口">
        <div class="shell">
            @php
                $entries = [
                    [
                        'key' => 'gallery',
                        'class' => 'edition-index-link--gallery',
                        'title' => '图库',
                        'note' => '按活动浏览',
                        'href' => route('media.index', ['view' => 'galleries']),
                    ],
                    [
                        'key' => 'photo',
                        'class' => 'edition-index-link--photo',
                        'title' => '照片',
                        'note' => '查找全部照片',
                        'href' => route('media.index', ['view' => 'photos', 'type' => 'image']),
                    ],
                    [
                        'key' => 'video',
                        'class' => 'edition-index-link--video',
                        'title' => '视频',
                        'note' => '浏览视频记录',
                        'href' => route('media.index', ['view' => 'photos', 'type' => 'video']),
                    ],
                ];
            @endphp

            <nav class="edition-index-list" aria-label="媒体库分类入口">
                @foreach ($entries as $entry)
                    <a href="{{ $entry['href'] }}" class="edition-index-link {{ $entry['class'] }}">
                        <span class="edition-index-copy">
                            <span class="edition-index-title">{{ $entry['title'] }}</span>
                            <span class="edition-index-note">{{ $entry['note'] }}</span>
                        </span>

                        <span class="edition-index-art" aria-hidden="true">
                            @if ($entry['key'] === 'gallery')
                                {{-- 错落相纸：钴蓝 + 墨黑蓝，浅蓝画布作留白 --}}
                                <svg class="edition-art edition-art--prints" viewBox="0 0 240 200" fill="none" aria-hidden="true">
                                    <defs>
                                        <clipPath id="edition-print-window">
                                            <rect x="96" y="72" width="104" height="64" rx="5"/>
                                        </clipPath>
                                    </defs>
                                    <g class="art-prints-back">
                                        <g transform="rotate(9 138 58)">
                                            <rect x="78" y="18" width="118" height="84" rx="9" fill="#2354eb"/>
                                            <rect x="90" y="30" width="94" height="60" rx="5" fill="#dfe8ff"/>
                                        </g>
                                    </g>
                                    <g class="art-prints-mid">
                                        <g transform="rotate(-7 104 78)">
                                            <rect x="42" y="32" width="122" height="92" rx="9" fill="#10182c"/>
                                            <rect x="54" y="44" width="98" height="68" rx="5" fill="#2354eb"/>
                                            <circle class="art-prints-sun" cx="128" cy="60" r="8" fill="#dfe8ff"/>
                                            <path d="M54 112l26-26 15 15 12-11 44 22H54Z" fill="#dfe8ff"/>
                                        </g>
                                    </g>
                                    <g class="art-prints-front">
                                        <g transform="rotate(2 148 114)">
                                            <rect x="84" y="60" width="128" height="106" rx="10" fill="#2354eb"/>
                                            <g clip-path="url(#edition-print-window)">
                                                <rect x="96" y="72" width="104" height="64" fill="#10182c"/>
                                                <circle class="art-prints-sun" cx="176" cy="88" r="8" fill="#dfe8ff"/>
                                                <path d="M96 136l26-28 17 15 14-11 47 24H96Z" fill="#dfe8ff"/>
                                            </g>
                                            <path d="M104 151h80" stroke="#dfe8ff" stroke-width="2.4" stroke-linecap="round"/>
                                        </g>
                                    </g>
                                </svg>
                            @elseif ($entry['key'] === 'photo')
                                {{-- 六叶光圈：钴蓝叶片连续层叠，中央留出六边形孔 --}}
                                <svg class="edition-art edition-art--aperture" viewBox="0 0 240 200" fill="none" aria-hidden="true">
                                    <circle class="art-aperture-ring" cx="120" cy="100" r="82" stroke="#10182c" stroke-width="2.4"/>
                                    <g class="art-aperture" stroke="#d5fc64" stroke-width="2" stroke-linejoin="round">
                                        <path d="M187.9 83.1A70 70 0 0 1 148.5 164L133.5 123.4 147 100Z" fill="#10182c"/>
                                        <path d="M187.9 83.1A70 70 0 0 1 148.5 164L133.5 123.4 147 100Z" transform="rotate(60 120 100)" fill="#2354eb"/>
                                        <path d="M187.9 83.1A70 70 0 0 1 148.5 164L133.5 123.4 147 100Z" transform="rotate(120 120 100)" fill="#10182c"/>
                                        <path d="M187.9 83.1A70 70 0 0 1 148.5 164L133.5 123.4 147 100Z" transform="rotate(180 120 100)" fill="#2354eb"/>
                                        <path d="M187.9 83.1A70 70 0 0 1 148.5 164L133.5 123.4 147 100Z" transform="rotate(240 120 100)" fill="#10182c"/>
                                        <path d="M187.9 83.1A70 70 0 0 1 148.5 164L133.5 123.4 147 100Z" transform="rotate(300 120 100)" fill="#2354eb"/>
                                    </g>
                                </svg>
                            @else
                                {{-- 播放胶片：白 + 青柠，齿孔等距排列 --}}
                                <svg class="edition-art edition-art--film" viewBox="0 0 240 200" fill="none" aria-hidden="true">
                                    <g class="art-film-back">
                                        <g transform="rotate(7 138 82)">
                                            <rect x="58" y="24" width="158" height="106" rx="12" stroke="#ffffff" stroke-width="2.2" opacity="0.55"/>
                                        </g>
                                    </g>
                                    <g class="art-film-front">
                                        <g transform="rotate(-6 120 104)">
                                            <rect x="28" y="44" width="184" height="120" rx="14" fill="#2354eb" stroke="#ffffff" stroke-width="2.8"/>
                                            <g fill="#ffffff">
                                                <rect x="42" y="53" width="12" height="8" rx="2.5"/>
                                                <rect x="66" y="53" width="12" height="8" rx="2.5"/>
                                                <rect x="90" y="53" width="12" height="8" rx="2.5"/>
                                                <rect x="114" y="53" width="12" height="8" rx="2.5"/>
                                                <rect x="138" y="53" width="12" height="8" rx="2.5"/>
                                                <rect x="162" y="53" width="12" height="8" rx="2.5"/>
                                                <rect x="186" y="53" width="12" height="8" rx="2.5"/>
                                                <rect x="42" y="147" width="12" height="8" rx="2.5"/>
                                                <rect x="66" y="147" width="12" height="8" rx="2.5"/>
                                                <rect x="90" y="147" width="12" height="8" rx="2.5"/>
                                                <rect x="114" y="147" width="12" height="8" rx="2.5"/>
                                                <rect x="138" y="147" width="12" height="8" rx="2.5"/>
                                                <rect x="162" y="147" width="12" height="8" rx="2.5"/>
                                                <rect x="186" y="147" width="12" height="8" rx="2.5"/>
                                            </g>
                                            <rect x="44" y="74" width="152" height="60" rx="7" fill="#d5fc64"/>
                                            <path class="art-play" d="M111 87.5 146 104l-35 16.5v-33Z" fill="#2354eb"/>
                                        </g>
                                    </g>
                                </svg>
                            @endif
                        </span>
                    </a>
                @endforeach
            </nav>
        </div>
    </section>

    {{-- ============================ 使用指南 ============================ --}}
    <section id="guide" class="edition-guide" data-nav-tone="light" aria-labelledby="guide-title">
        <div class="shell edition-guide-grid">
            <div class="edition-guide-intro">
                <h2 id="guide-title" class="edition-section-title">使用指南</h2>
                <p class="edition-copy">
                    @if (config('visionsy.media.guest_browse', true))
                        访客可先浏览公开缩略图；登录并完成校园网激活后，按账号权限查看预览与分级下载。
                    @else
                        登录并完成校园网激活后，按账号权限查看预览与分级下载。
                    @endif
                </p>
                <a href="{{ route('media.index') }}" class="edition-text-link mt-7">
                    打开媒体库
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-5.5-5.5L19 12l-5.5 5.5"/>
                    </svg>
                </a>
            </div>

            @php
                $steps = [
                    [
                        'icon' => 'mail',
                        'title' => '注册并验证邮箱',
                        'copy' => '使用邮箱创建账号，输入邮件中的 6 位验证码完成验证。',
                    ],
                    [
                        'icon' => 'campus',
                        'title' => '连接校园网激活',
                        'copy' => '在校园网环境登录一次完成激活；激活用于确认校内身份，不直接开放高清下载。',
                    ],
                    [
                        'icon' => 'download',
                        'title' => '检索与分级下载',
                        'copy' => '按活动、署名、地点或标签查找；登录后按账号权限查看预览，原图与高清文件分级下载。',
                    ],
                ];
            @endphp

            <ol class="edition-guide-list">
                @foreach ($steps as $step)
                    <li class="edition-guide-step">
                        <span class="edition-guide-icon" aria-hidden="true">
                            @if ($step['icon'] === 'mail')
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                    <rect x="3.5" y="5.5" width="17" height="13" rx="2.5"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 7.5 7.5 5.5 7.5-5.5"/>
                                </svg>
                            @elseif ($step['icon'] === 'campus')
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 20.5s6-5.2 6-10.5a6 6 0 1 0-12 0c0 5.3 6 10.5 6 10.5Z"/>
                                    <circle cx="12" cy="10" r="2.2"/>
                                </svg>
                            @else
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v11m0 0 4.2-4.2M12 15l-4.2-4.2M5 19.5h14"/>
                                </svg>
                            @endif
                        </span>
                        <div>
                            <h3 class="edition-guide-title">{{ $step['title'] }}</h3>
                            <p class="edition-guide-copy">{{ $step['copy'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
@endsection

@push('scripts')
<script>
(() => {
    const frame = document.querySelector('.edition-hero-frame');
    const reticle = frame ? frame.querySelector('.edition-reticle') : null;
    if (!frame || !reticle) return;

    const svg = reticle.querySelector('svg');
    const finePointer = window.matchMedia('(pointer: fine)');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    const SIZE = 38;
    const HALF = SIZE / 2;
    const EDGE = 20;
    const HOME_RIGHT = 0.08;
    const HOME_TOP = 0.30;

    let enabled = false;
    let frameRect = null;
    let rectDirty = true;
    let raf = 0;
    let initRaf = 0;
    let pending = null;
    let tracking = false;
    let lastClient = null;
    let lastKey = '';
    let pulse = null;

    const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

    const bounds = () => {
        const width = frameRect.width;
        const height = frameRect.height;
        const minX = Math.min(HALF + EDGE, width / 2);
        const maxX = Math.max(width - HALF - EDGE, minX);
        const minY = Math.min(HALF + EDGE, height / 2);
        const maxY = Math.max(height - HALF - EDGE, minY);
        return { minX, maxX, minY, maxY };
    };

    const measure = () => {
        frameRect = frame.getBoundingClientRect();
        rectDirty = false;
    };

    const homeCenter = () => {
        const { minX, maxX, minY, maxY } = bounds();
        return {
            x: clamp(frameRect.width * (1 - HOME_RIGHT) - HALF, minX, maxX),
            y: clamp(frameRect.height * HOME_TOP + HALF, minY, maxY),
        };
    };

    const pointerCenter = (clientX, clientY) => {
        const { minX, maxX, minY, maxY } = bounds();
        return {
            x: clamp(clientX - frameRect.left, minX, maxX),
            y: clamp(clientY - frameRect.top, minY, maxY),
        };
    };

    const place = (x, y) => {
        const key = `${Math.round(x * 10)}:${Math.round(y * 10)}`;
        if (key === lastKey) return;
        lastKey = key;
        reticle.style.transform = `translate3d(${(x - HALF).toFixed(1)}px, ${(y - HALF).toFixed(1)}px, 0)`;
    };

    const flush = () => {
        raf = 0;
        if (!enabled) return;
        if (rectDirty || !frameRect) measure();

        if (pending) {
            const next = pending;
            pending = null;
            if (next.type === 'pointer') {
                const point = pointerCenter(next.x, next.y);
                place(point.x, point.y);
            } else {
                const home = homeCenter();
                place(home.x, home.y);
            }
            return;
        }

        if (tracking && lastClient) {
            const point = pointerCenter(lastClient.x, lastClient.y);
            place(point.x, point.y);
        } else {
            const home = homeCenter();
            place(home.x, home.y);
        }
    };

    const schedule = (next) => {
        pending = next;
        if (!raf) raf = requestAnimationFrame(flush);
    };

    const isCopyArea = (target) => target instanceof Element && !!target.closest('.edition-hero-copy');

    const track = (event) => {
        if (!enabled || event.pointerType === 'touch') return;
        if (isCopyArea(event.target)) {
            tracking = false;
            lastClient = null;
            schedule({ type: 'home' });
            return;
        }
        tracking = true;
        lastClient = { x: event.clientX, y: event.clientY };
        schedule({ type: 'pointer', x: event.clientX, y: event.clientY });
    };

    const release = () => {
        if (!enabled) return;
        tracking = false;
        lastClient = null;
        schedule({ type: 'home' });
    };

    const pulseFocus = () => {
        if (!enabled || !svg || typeof svg.animate !== 'function' || !frameRect) return;
        if (pulse) pulse.cancel();
        const animation = svg.animate([
            { offset: 0, transform: 'scale(1)', color: 'rgba(255, 255, 255, 0.92)' },
            { offset: 0.24, transform: 'scale(0.64)', color: '#d5fc64' },
            { offset: 0.44, transform: 'scale(0.74)', color: '#d5fc64' },
            { offset: 0.74, transform: 'scale(1.06)', color: '#d5fc64' },
            { offset: 1, transform: 'scale(1)', color: 'rgba(255, 255, 255, 0.92)' },
        ], {
            duration: 420,
            easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)',
        });
        pulse = animation;
        animation.onfinish = () => {
            if (pulse === animation) pulse = null;
        };
    };

    const onPointerDown = (event) => {
        if (!enabled || event.button !== 0 || event.pointerType === 'touch') return;
        if (event.target instanceof Element && event.target.closest('.edition-hero-copy, a, button, input, label, select, textarea')) return;
        if (!frameRect || rectDirty) measure();
        const point = pointerCenter(event.clientX, event.clientY);
        tracking = true;
        lastClient = { x: event.clientX, y: event.clientY };
        place(point.x, point.y);
        pulseFocus();
    };

    const onScroll = () => {
        if (enabled) rectDirty = true;
    };

    const onResize = () => {
        if (!enabled) return;
        rectDirty = true;
        schedule(null);
    };

    const disable = () => {
        if (raf) cancelAnimationFrame(raf);
        if (initRaf) cancelAnimationFrame(initRaf);
        raf = 0;
        initRaf = 0;
        pending = null;
        tracking = false;
        lastClient = null;
        lastKey = '';
        if (pulse) {
            pulse.cancel();
            pulse = null;
        }
        frame.classList.remove('is-reticle-live');
        reticle.style.transition = '';
        reticle.style.transform = '';
        rectDirty = true;
    };

    const enable = () => {
        rectDirty = true;
        measure();
        frame.classList.add('is-reticle-live');
        reticle.style.transition = 'none';
        lastKey = '';
        const home = homeCenter();
        place(home.x, home.y);
        if (initRaf) cancelAnimationFrame(initRaf);
        initRaf = requestAnimationFrame(() => {
            initRaf = 0;
            if (enabled) reticle.style.transition = '';
        });
    };

    const sync = () => {
        const shouldEnable = finePointer.matches && !reducedMotion.matches;
        if (shouldEnable === enabled) return;
        enabled = shouldEnable;
        if (enabled) enable();
        else disable();
    };

    const listen = (query, handler) => {
        if (typeof query.addEventListener === 'function') query.addEventListener('change', handler);
        else if (typeof query.addListener === 'function') query.addListener(handler);
    };

    frame.addEventListener('pointermove', track, { passive: true });
    frame.addEventListener('pointerleave', release, { passive: true });
    frame.addEventListener('pointercancel', release, { passive: true });
    frame.addEventListener('pointerdown', onPointerDown, { passive: true });
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onResize, { passive: true });
    if ('ResizeObserver' in window) new ResizeObserver(onResize).observe(frame);
    listen(finePointer, sync);
    listen(reducedMotion, sync);
    sync();
})();
</script>
@endpush
