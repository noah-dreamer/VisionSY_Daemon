@extends('layouts.app')

@section('title', $gallery->name.' · 图库 · VisionSY')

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
@endphp

@section('content')
    <div class="library-page" data-nav-tone="light">
        <section class="library-shell">
            <a href="{{ route('media.index', ['view' => 'galleries']) }}" class="library-back">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                返回图库列表
            </a>

            <header class="library-gallery-masthead">
                <div class="library-gallery-masthead__text">
                    <p class="library-eyebrow">
                        <span class="library-eyebrow__mark" aria-hidden="true"></span>
                        活动图库 · GALLERY INDEX
                    </p>
                    <h1 class="library-gallery-masthead__title">{{ $gallery->name }}</h1>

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
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                                    扫描图库
                                </button>
                            </form>
                        @elseif (config('management.dashboard_url'))
                            <a href="{{ rtrim((string) config('management.dashboard_url'), '/') }}#galleries" class="library-btn library-btn--outline library-gallery-masthead__admin">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                                管理图库
                            </a>
                        @else
                            <p class="library-gallery-masthead__admin-note">图库扫描已迁移至独立管理控制台，请在那里管理图库。</p>
                        @endif
                    @endif
                @endauth
            </header>

            <div class="library-viewbar">
                @can('create', App\Models\MediaResource::class)
                    <a class="library-btn library-btn--primary" href="{{ route('media.create', ['gallery' => $gallery]) }}">上传素材</a>
                @endcan
                @include('media._display')
            </div>
            <x-library.search-filters
                :action="route('media.galleries.show', $gallery)"
                :keyword="$keyword"
                :selected-tag="$selectedTag"
                :type="$type"
                :types="$types"
                :show-type="true"
                :hidden="$filterHidden"
                :reset-url="$resetUrl"
                scope-hint="搜索范围：图库「{{ $gallery->name }}」内的素材（标题、文件名、相机与素材标签；另可按署名或拍摄日期，如 2026-10-08 查找）；标签为精确匹配。"
                id-prefix="gallery-asset-filters"
                form-label="搜索当前图库中的素材"
                search-label="搜索本图库素材"
                search-placeholder="搜索本图库的标题、署名或日期…"
                tag-label="素材标签（精确匹配）"
                tag-placeholder="输入完整素材标签…"
            />

            @if (! $resources->isEmpty() || $hasActiveFilters || $canManageArchived)
                <div class="library-indexbar">
                    @if (! $resources->isEmpty() || $hasActiveFilters)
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
                        <nav class="library-archive-nav" aria-label="素材状态">
                            <a href="{{ route('media.galleries.show', $gallery) }}"
                               @if (! $showingArchived) aria-current="page" @endif
                               class="{{ $showingArchived ? '' : 'is-active' }}">正常素材</a>
                            <span class="library-archive-nav__divider" aria-hidden="true">|</span>
                            <a href="{{ route('media.galleries.show', ['gallery' => $gallery, 'status' => 'archived']) }}"
                               @if ($showingArchived) aria-current="page" @endif
                               class="{{ $showingArchived ? 'is-active' : '' }}">已归档</a>
                            @if ($showingArchived)
                                <span class="library-archive-nav__note">当前显示您有权管理的已归档素材</span>
                            @endif
                        </nav>
                    @endif
                </div>
            @endif

            @if ($resources->isEmpty())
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
                        :action-url="route('media.index', ['view' => 'galleries'])"
                        action-label="返回图库列表"
                        :secondary-url="route('media.index', ['view' => 'photos'])"
                        secondary-label="浏览全部素材"
                    />
                @else
                    <x-library.empty-state
                        title="此图库暂无可见素材"
                        description="此图库暂时没有可浏览的素材。可以返回图库列表查看其他活动。"
                        :action-url="route('media.index', ['view' => 'galleries'])"
                        action-label="返回图库列表"
                        :secondary-url="route('media.index', ['view' => 'photos'])"
                        secondary-label="浏览全部素材"
                    />
                @endif
            @else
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
            @endif
        </section>
    </div>
@endsection
