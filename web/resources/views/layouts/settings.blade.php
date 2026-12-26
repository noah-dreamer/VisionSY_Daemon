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
@endsection
