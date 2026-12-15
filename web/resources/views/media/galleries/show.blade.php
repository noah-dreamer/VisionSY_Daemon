@extends('layouts.app')

@section('title', $gallery->name.' · 图库 · VisionSY')

@push('head')
    <style>
        @media (prefers-reduced-motion: no-preference) {
            @view-transition {
                navigation: auto;
            }
        }
    </style>
@endpush

@php
    $keyword = trim((string) ($keyword ?? request()->query('q', '')));
    $selectedTag = trim((string) ($selectedTag ?? request()->query('tag', '')));
    $type = in_array($type ?? null, ['image', 'video', 'other'], true) ? $type : '';
    $types = $types ?? \App\Enums\MediaType::cases();
    $showingArchived = (bool) ($showingArchived ?? false);
    $canManageArchived = (bool) ($canManageArchived ?? false);
    $filterRouteParams = $showingArchived
        ? ['gallery' => $gallery, 'status' => 'archived']
        : ['gallery' => $gallery];
    $filterHidden = $showingArchived ? ['status' => 'archived'] : [];
    $resetUrl = route('media.galleries.show', $filterRouteParams);
    $hasActiveFilters = $keyword !== '' || $selectedTag !== '' || $type !== '';

    $selectedType = collect($types)->first(static fn ($typeOption) => $typeOption->value === $type);
    $typeLabel = $selectedType?->label();

    $normalUrl = route('media.galleries.show', $gallery);
    $archivedUrl = route('media.galleries.show', ['gallery' => $gallery, 'status' => 'archived']);
@endphp

@section('content')
    <div class="library-page library-gallery-page" data-nav-tone="light">
        <section class="library-shell">
            <div class="library-gallery-topline">
                <a href="{{ route('media.galleries.index') }}" class="library-back">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                    返回图库列表
                </a>
            </div>

            <header class="library-gallery-masthead">
                <div class="library-gallery-masthead__text">
                    <div class="library-gallery-masthead__title-row">
                        <x-library.frame-mark class="library-gallery-masthead__mark" tone="blue" />
                        <h1 class="library-gallery-masthead__title">{{ $gallery->name }}</h1>
                    </div>

                    <p class="library-gallery-masthead__meta">
                        @if ($gallery->event_started_at)
                            <time datetime="{{ $gallery->event_started_at->format('Y-m-d') }}">{{ $gallery->event_started_at->format('Y-m-d') }}</time>
                            @if ($gallery->event_ended_at)
                                <span aria-hidden="true">~</span>
                                <time datetime="{{ $gallery->event_ended_at->format('Y-m-d') }}">{{ $gallery->event_ended_at->format('Y-m-d') }}</time>
                            @endif
                            <span class="library-gallery-masthead__dot" aria-hidden="true">·</span>
                        @endif
                        <span>{{ $resources->total() }} 项素材</span>
                        @if ($gallery->storageSource)
                            <span class="library-gallery-masthead__dot" aria-hidden="true">·</span>
                            <span class="library-gallery-masthead__source">{{ $gallery->storageSource->name }}</span>
                        @endif
                    </p>

                    @if ($gallery->description)
                        <p class="library-gallery-masthead__description">{{ $gallery->description }}</p>
                    @endif

                    @if ($gallery->tagList())
                        <x-library.tag-chips
                            :tags="$gallery->tagList()"
                            route-name="media.galleries.index"
                            label="图库标签"
                        />
                    @endif
                </div>

                @auth
                    @if ($canManage)
                        @if (config('management.legacy_admin_enabled'))
                            <form method="POST" action="{{ route('admin.galleries.scan', $gallery) }}" class="library-gallery-masthead__admin">
                                @csrf
                                <button type="submit" class="library-btn library-btn--outline">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                                    扫描图库
                                </button>
                            </form>
                        @elseif (config('management.dashboard_url'))
                            <a href="{{ rtrim((string) config('management.dashboard_url'), '/') }}#galleries" class="library-btn library-btn--outline library-gallery-masthead__admin">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                                管理图库
                            </a>
                        @else
                            <p class="library-gallery-masthead__admin-note">图库扫描已迁移至独立管理控制台，请在那里管理图库。</p>
                        @endif
                    @endif
                @endauth
            </header>

            <div class="library-workbench">
                <x-library.search-filters
                    :action="route('media.galleries.show', $gallery)"
                    :keyword="$keyword"
                    :selected-tag="$selectedTag"
                    :type="$type"
                    :types="$types"
                    :show-type="true"
                    :hidden="$filterHidden"
                    :reset-url="$resetUrl"
                    scope-hint="搜索范围：图库「{{ $gallery->name }}」内的素材（标题、文件名、相机与素材标签；另可按署名、活动地点或拍摄日期，如 2026-10-08 查找）；标签为精确匹配。"
                    id-prefix="gallery-asset-filters"
                    form-label="搜索当前图库中的素材"
                    search-label="搜索本图库素材"
                    search-placeholder="搜索本图库的标题、署名、地点或日期…"
                    tag-label="素材标签（精确匹配）"
                    tag-placeholder="输入完整素材标签…"
                />
            </div>

            @if (! $resources->isEmpty())
                <div class="library-results-region" x-data="libraryDensity()">
                    <div class="library-indexbar">
                        <x-library.results-summary
                            :total="$resources->total()"
                            unit="项素材"
                            :keyword="$keyword"
                            :selected-tag="$selectedTag"
                            :type="$type"
                            :type-label="$typeLabel"
                            route-name="media.galleries.show"
                            :route-params="$filterRouteParams"
                            :reset-url="$resetUrl"
                        />

                        <div class="library-indexbar__tools">
                            @if ($canManageArchived)
                                <x-library.archive-nav
                                    :showing-archived="$showingArchived"
                                    :normal-url="$normalUrl"
                                    :archived-url="$archivedUrl"
                                    :note="$showingArchived ? '当前显示您有权管理的已归档素材' : ''"
                                />
                            @endif
                            <x-library.density-switch />
                        </div>
                    </div>

                    <div class="library-asset-grid">
                        @foreach ($resources as $resource)
                            <x-library.resource-card
                                :resource="$resource"
                                :gallery="$gallery"
                                :archived-context="$showingArchived"
                                :show-raw="true"
                            />
                        @endforeach
                    </div>
                    <div class="library-pagination">{{ $resources->links() }}</div>
                </div>
            @else
                @if ($hasActiveFilters || $canManageArchived)
                    <div class="library-indexbar">
                        @if ($hasActiveFilters)
                            <x-library.results-summary
                                :total="$resources->total()"
                                unit="项素材"
                                :keyword="$keyword"
                                :selected-tag="$selectedTag"
                                :type="$type"
                                :type-label="$typeLabel"
                                route-name="media.galleries.show"
                                :route-params="$filterRouteParams"
                                :reset-url="$resetUrl"
                            />
                        @endif

                        @if ($canManageArchived)
                            <div class="library-indexbar__tools">
                                <x-library.archive-nav
                                    :showing-archived="$showingArchived"
                                    :normal-url="$normalUrl"
                                    :archived-url="$archivedUrl"
                                    :note="$showingArchived ? '当前显示您有权管理的已归档素材' : ''"
                                />
                            </div>
                        @endif
                    </div>
                @endif

                @if ($hasActiveFilters)
                    <x-library.empty-state
                        title="本图库没有符合条件的素材"
                        description="当前关键词、素材标签或类型没有匹配到素材。可以调整筛选条件，或直接清除全部筛选。"
                        :reset-url="$resetUrl"
                        reset-label="清除全部筛选"
                    />
                @elseif ($canManage)
                    <x-library.empty-state
                        title="此图库暂无素材"
                        description="此图库尚未包含可浏览的素材。可返回图库列表，或稍后重新扫描。"
                        :action-url="route('media.galleries.index')"
                        action-label="返回图库列表"
                        :secondary-url="route('media.index', ['view' => 'photos'])"
                        secondary-label="浏览全部素材"
                    />
                @else
                    <x-library.empty-state
                        title="此图库暂无可见素材"
                        description="此图库暂时没有可浏览的素材。可以返回图库列表查看其他活动。"
                        :action-url="route('media.galleries.index')"
                        action-label="返回图库列表"
                        :secondary-url="route('media.index', ['view' => 'photos'])"
                        secondary-label="浏览全部素材"
                    />
                @endif
            @endif
        </section>
    </div>
@endsection
