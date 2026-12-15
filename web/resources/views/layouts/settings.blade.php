@extends('layouts.app')

@section('no-footer', true)

@section('content')
@php
    $settingsIsAdmin = auth()->user()->isSystemAdmin();

    $visibleGroups = collect($navItems)
        ->filter(fn ($group) => ! (($group['adminOnly'] ?? false) && ! $settingsIsAdmin))
        ->map(function ($group) {
            $group['items'] = array_values($group['items']);

            return $group;
        })
        ->filter(fn ($group) => count($group['items']) > 0)
        ->values();

    $settingsNavUrl = function (array $item) {
        return (! config('management.legacy_admin_enabled') && str_starts_with($item['route'], 'admin.') && config('management.dashboard_url'))
            ? config('management.dashboard_url')
            : route($item['route']);
    };

    $currentSettingsItem = collect($visibleGroups)
        ->flatMap(fn ($group) => $group['items'])
        ->first(fn ($item) => request()->routeIs($item['match']));
@endphp

<div class="member-settings">
    <div class="member-settings-shell">

        {{-- 桌面端：固定设置导航 --}}
        <aside class="member-settings-rail" aria-label="设置导航">
            <div class="member-settings-railhead">
                <div class="member-settings-brandline">
                    <img src="{{ asset('images/brand/logo.png') }}" alt="VisionSY" class="member-settings-logo">
                    <div>
                        <p class="member-kicker">账户设置</p>
                        <p>{{ $settingsIsAdmin ? '个人中心与系统管理' : '个人中心与账户安全' }}</p>
                    </div>
                </div>
            </div>

            <nav class="member-settings-nav">
                @forelse ($visibleGroups as $group)
                    <div class="member-nav-group">
                        <h3 class="member-nav-group-label">{{ $group['label'] }}</h3>

                        <div class="member-nav-items">
                            @foreach ($group['items'] as $item)
                                @php
                                    $isCurrent = request()->routeIs($item['match']);
                                @endphp

                                <a
                                    href="{{ $settingsNavUrl($item) }}"
                                    @if ($isCurrent) aria-current="page" @endif
                                    class="member-nav-link {{ $isCurrent ? 'is-current' : '' }}"
                                >
                                    <svg
                                        class="member-nav-icon"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        stroke-width="1.7"
                                        aria-hidden="true"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="{{ $item['icon'] }}"
                                        />
                                    </svg>

                                    <span class="member-nav-text">{{ $item['label'] }}</span>
                                    <span class="member-nav-arrow" aria-hidden="true"></span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="member-nav-empty">暂无可用的设置项。</p>
                @endforelse
            </nav>

            <p class="member-settings-railfoot">VisionSY · 校园媒体资产</p>
        </aside>

        <div class="member-settings-body">

            {{-- 移动端：紧凑可展开设置导航 --}}
            <div class="member-settings-mobile">
                <details class="member-mobile-menu">
                    <summary class="member-mobile-summary">
                        <span class="member-mobile-summary-icon" aria-hidden="true">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $currentSettingsItem['icon'] ?? 'M4 6h16M4 12h16M4 18h16' }}"/>
                            </svg>
                        </span>
                        <span class="member-mobile-summary-copy">
                            <span class="member-mobile-summary-label">设置导航</span>
                            <span class="member-mobile-summary-current">{{ $currentSettingsItem['label'] ?? '选择设置项' }}</span>
                        </span>
                        <svg class="member-mobile-summary-chevron" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                        </svg>
                    </summary>

                    <nav class="member-mobile-nav" aria-label="设置导航">
                        @forelse ($visibleGroups as $group)
                            <div class="member-mobile-group">
                                <span class="member-mobile-group-label">{{ $group['label'] }}</span>

                                <div class="member-mobile-links">
                                    @foreach ($group['items'] as $item)
                                        @php
                                            $isCurrent = request()->routeIs($item['match']);
                                        @endphp

                                        <a
                                            href="{{ $settingsNavUrl($item) }}"
                                            @if ($isCurrent) aria-current="page" @endif
                                            class="member-mobile-link {{ $isCurrent ? 'is-current' : '' }}"
                                        >
                                            <svg
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor"
                                                stroke-width="1.75"
                                                aria-hidden="true"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    d="{{ $item['icon'] }}"
                                                />
                                            </svg>

                                            <span>{{ $item['label'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="member-nav-empty">暂无可用的设置项。</p>
                        @endforelse
                    </nav>
                </details>
            </div>

            <div class="member-settings-main">
                <header class="member-settings-head">
                    <div>
                        <p class="member-kicker">个人账户</p>
                        <h1 class="member-settings-title">@yield('page-title', '设置')</h1>
                    </div>
                    <svg class="member-focus-mark" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                        <path d="M6 18V9a3 3 0 0 1 3-3h9M30 6h9a3 3 0 0 1 3 3v9M42 30v9a3 3 0 0 1-3 3h-9M18 42H9a3 3 0 0 1-3-3v-9" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        <circle cx="24" cy="24" r="7.5" stroke="currentColor" stroke-width="1.8"/>
                        <path d="M24 16.5v4.2l3.3 2.1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </header>

                {{-- 字段错误由各字段就地显示，此处不输出全局错误栏，避免重复提示。 --}}
                <div class="member-settings-scroll">
                    @yield('settings-content')
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
