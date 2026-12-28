@extends('layouts.app')

@section('no-footer', true)

@section('content')
@if(request()->routeIs('settings.*'))
    <div class="member-page preferences">
        <a class="account-link" href="{{ route('dashboard') }}"><x-symbol name="back"/> 返回个人中心</a>
        <h1 class="account-title">账号设置</h1>
        <nav aria-label="账号设置">
            <a href="{{ route('settings.index') }}" @if(request()->routeIs('settings.index')) aria-current="page" @endif>个人资料</a>
            <a href="{{ route('settings.password') }}" @if(request()->routeIs('settings.password')) aria-current="page" @endif>账号安全</a>
        </nav>
        @yield('settings-content')
    </div>
@else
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

<div class="member-page member-settings {{ request()->routeIs('admin.*') ? 'member-settings-wide' : '' }}">
    <nav class="settings-nav" aria-label="设置导航">
        @foreach ($visibleGroups as $group)
            <div class="settings-links" role="group" aria-label="{{ $group['label'] }}">
                @foreach ($group['items'] as $item)
                    <a href="{{ $settingsNavUrl($item) }}" @if(request()->routeIs($item['match'])) aria-current="page" @endif>
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>
    <div class="settings-content">
        <h1 class="account-title">@yield('page-title', '设置')</h1>
        @yield('settings-content')
    </div>
</div>
@endif
@endsection
