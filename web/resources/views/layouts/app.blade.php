<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1,viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', 'VisionSY 校园媒体资产管理系统 · 统一归档、分级取用、校园网激活。')">
    <link rel="icon" href="{{ asset('images/brand/favicon.ico') }}?v=1" sizes="any">
    <title>@yield('title', 'VisionSY · 校园媒体资产管理系统')</title>
    @stack('head')
    @if (request()->routeIs('media.index', 'media.galleries.*', 'home'))
        <link rel="expect" blocking="render" href="#collection-ready">
        <script>
            // Keep exactly one image in the shared transition; all other
            // thumbnails are ordinary parts of the list snapshot.
            function markSharedPhoto(event) {
                const transition = event.viewTransition;
                if (!transition) return;
                transition.ready.catch(() => {});
                const url = event.activation?.entry?.url || window.navigation?.activation?.from?.url;
                const id = url && new URL(url).pathname.match(/\/media\/(\d+)$/)?.[1];
                if (!id) return;
                const card = document.querySelector('[data-media-library-resource-id="' + id + '"]');
                const image = card?.querySelector('[data-media-library-card-link=cover], img');
                if (!image) return;
                if (event.type === 'pagereveal') transition.types?.add('photo-return');
                image.style.viewTransitionName = 'vs-media-' + id;
                const reset = () => image.style.removeProperty('view-transition-name');
                transition.finished.then(reset, reset);
            }
            addEventListener('pageswap', markSharedPhoto);
            addEventListener('pagereveal', markSharedPhoto);
        </script>
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body id="top" class="flex min-h-screen flex-col {{ request()->routeIs('home','media.show') ? 'vs-dark' : 'vs-member' }}">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[80] focus:rounded focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:shadow-lift">跳转到主要内容</a>
    <svg class="fixed h-0 w-0" aria-hidden="true" focusable="false">
        <defs>
        @foreach(['top-lens', 'account-lens', 'dock-lens', 'tab-lens', 'drop-lens'] as $lens)
            <filter id="{{ $lens }}" x="0%" y="0%" width="100%" height="100%" color-interpolation-filters="sRGB">
                <feImage id="{{ $lens }}-map" x="0" y="0" width="100%" height="100%" preserveAspectRatio="none" result="map"/>
                <feDisplacementMap id="{{ $lens }}-dr" in="SourceGraphic" in2="map" scale="0" xChannelSelector="R" yChannelSelector="G" result="dispR"/>
                <feColorMatrix in="dispR" type="matrix" values="1 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 1 0" result="chR"/>
                <feDisplacementMap id="{{ $lens }}-dg" in="SourceGraphic" in2="map" scale="0" xChannelSelector="R" yChannelSelector="G" result="dispG"/>
                <feColorMatrix in="dispG" type="matrix" values="0 0 0 0 0  0 1 0 0 0  0 0 0 0 0  0 0 0 1 0" result="chG"/>
                <feDisplacementMap id="{{ $lens }}-db" in="SourceGraphic" in2="map" scale="0" xChannelSelector="R" yChannelSelector="G" result="dispB"/>
                <feColorMatrix in="dispB" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 1 0 0  0 0 0 1 0" result="chB"/>
                <feBlend mode="screen" in="chR" in2="chG" result="chRG"/>
                <feBlend mode="screen" in="chRG" in2="chB"/>
            </filter>
        @endforeach
        </defs>
    </svg>
    @include('partials.navigation')
    <main id="main" class="flex flex-1 flex-col {{ request()->routeIs('home') ? '' : 'pt-16' }}">
        @yield('content')
        @if (request()->routeIs('media.index', 'media.galleries.*', 'home'))
            <span id="collection-ready" hidden></span>
        @endif
    </main>
    @hasSection('no-footer')
    @else
        <x-site-footer :latest="$latest ?? null" />
    @endif

    @php
        $toastMessage = session('status')
            ?: ($errors->has('status') ? $errors->first('status') : null);

        $toastTone = session('status')
            ? 'success'
            : ($errors->has('status') ? 'error' : null);
    @endphp

    @if ($toastMessage)
        <div
            x-data="{
                show: false,
                total: 4000,
                remaining: 4000,
                progress: 100,
                lastTick: null,
                interval: null,

                init() {
                    requestAnimationFrame(() => {
                        this.show = true;
                        this.resume();
                    });
                },

                consumeElapsed() {
                    const now = Date.now();

                    if (this.lastTick !== null) {
                        this.remaining = Math.max(
                            0,
                            this.remaining - (now - this.lastTick)
                        );
                    }

                    this.lastTick = now;
                    this.progress = (this.remaining / this.total) * 100;
                },

                pause() {
                    if (! this.interval) return;

                    this.consumeElapsed();
                    clearInterval(this.interval);
                    this.interval = null;

                    if (this.remaining <= 0) {
                        this.show = false;
                    }
                },

                resume() {
                    if (! this.show || this.interval || this.remaining <= 0) {
                        return;
                    }

                    this.lastTick = Date.now();

                    this.interval = setInterval(() => {
                        this.consumeElapsed();

                        if (this.remaining <= 0) {
                            this.close();
                        }
                    }, 30);
                },

                close() {
                    if (this.interval) {
                        clearInterval(this.interval);
                        this.interval = null;
                    }

                    this.show = false;
                }
            }"
            x-show="show"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 -translate-y-3 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
            @mouseenter="pause"
            @mouseleave="resume"
            @keydown.escape.window="close"
            class="vs-toast fixed right-4 top-20 z-[75] w-[calc(100%-2rem)] max-w-sm overflow-hidden rounded-2xl border bg-white shadow-card sm:right-6
                   {{ $toastTone === 'error'
                       ? 'border-red-200'
                       : 'border-neutral-200' }}"
            role="{{ $toastTone === 'error' ? 'alert' : 'status' }}"
            x-cloak
        >
            <div class="flex items-start gap-3 px-4 py-3.5">
                <div
                    class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full
                           {{ $toastTone === 'error'
                               ? 'bg-red-100 text-red-600'
                               : 'bg-neutral-100 text-neutral-900' }}"
                >
                    @if ($toastTone === 'error')
                        <svg
                            class="h-3.5 w-3.5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2.4"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"
                            />
                        </svg>
                    @else
                        <svg
                            class="h-3.5 w-3.5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="3"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="m4.5 12.75 6 6 9-13.5"
                            />
                        </svg>
                    @endif
                </div>

                <p class="flex-1 pt-px text-sm text-ink-800">
                    {{ $toastMessage }}
                </p>

                <button
                    type="button"
                    @click="close"
                    class="-m-1 shrink-0 rounded-lg p-1 text-ink-400 transition hover:bg-ink-100 hover:text-ink-700"
                    aria-label="关闭提示"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2"
                        aria-hidden="true"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M6 18 18 6M6 6l12 12"
                        />
                    </svg>
                </button>
            </div>

            <div
                class="h-1 w-full
                       {{ $toastTone === 'error'
                           ? 'bg-red-100'
                           : 'bg-neutral-100' }}"
            >
                <div
                    class="h-full transition-[width] duration-100 ease-linear
                           {{ $toastTone === 'error'
                               ? 'bg-red-500'
                               : 'bg-neutral-800' }}"
                    :style="`width: ${progress}%`"
                ></div>
            </div>
        </div>
    @endif

    @stack('scripts')
</body>
</html>
