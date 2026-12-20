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
@endphp

<div class="member-settings">
    <div class="member-settings-shell">

        {{-- 桌面端：固定设置导航 --}}
        <aside class="member-settings-rail" aria-label="设置导航">
            <div class="member-settings-railhead">
                <p class="member-kicker">
                    <span class="member-dot" aria-hidden="true"></span>
                    账户 / SETTINGS
                </p>
                <p>{{ $settingsIsAdmin ? '个人中心与系统管理' : '个人中心与账户安全' }}</p>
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
                                        stroke-width="1.6"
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

            {{-- 移动端：横向设置导航 --}}
            <div class="member-settings-mobile">
                <nav class="member-mobile-nav" aria-label="设置导航">
                    @foreach ($visibleGroups as $group)
                        <span class="member-mobile-group">{{ $group['label'] }}</span>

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
                                    stroke-width="1.7"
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
                    @endforeach
                </nav>
            </div>

            <div class="member-settings-main">
                <header class="member-settings-head">
                    <p class="member-kicker">账户与设置 / ACCOUNT</p>
                    <h1 class="member-settings-title">@yield('page-title', '设置')</h1>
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
