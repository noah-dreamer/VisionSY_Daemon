@extends('layouts.app')

@section('title', '媒体库 · VisionSY')

@php
    $keyword = trim((string) ($keyword ?? request()->query('q', '')));
    $selectedTag = trim((string) ($selectedTag ?? request()->query('tag', '')));
    $type = in_array($type ?? null, ['image', 'video', 'other'], true) ? $type : '';
    $types = $types ?? \App\Enums\MediaType::cases();
    $showingArchived = (bool) ($showingArchived ?? false);
    $canManageArchived = (bool) ($canManageArchived ?? false);
    $isGalleries = $viewMode === 'galleries';

    $hasActiveFilters = $isGalleries
        ? ($keyword !== '' || $selectedTag !== '')
        : ($keyword !== '' || $selectedTag !== '' || $type !== '');

    $photoBaseQuery = ['view' => 'photos'];

    if ($showingArchived) {
        $photoBaseQuery['status'] = 'archived';
    }

    $photoResetUrl = route('media.index', $photoBaseQuery);
    $galleryResetUrl = route('media.index', ['view' => 'galleries']);

    $carriedFilters = array_filter([
        'q' => $keyword !== '' ? $keyword : null,
        'tag' => $selectedTag !== '' ? $selectedTag : null,
    ]);

    $galleriesTabUrl = route('media.index', array_merge(['view' => 'galleries'], $carriedFilters));
    $photosTabUrl = route('media.index', array_merge(['view' => 'photos'], $carriedFilters));

    $statusFilters = $carriedFilters;

    if ($type !== '') {
        $statusFilters['type'] = $type;
    }

    $normalStatusUrl = route('media.index', array_merge(['view' => 'photos'], $statusFilters));
    $archivedStatusUrl = route('media.index', array_merge(['view' => 'photos', 'status' => 'archived'], $statusFilters));

    $selectedType = collect($types)->first(static fn ($typeOption) => $typeOption->value === $type);
    $typeLabel = $selectedType?->label();

    $currentCount = $isGalleries
        ? (isset($galleries) ? (int) $galleries->total() : 0)
        : (isset($resources) ? (int) $resources->total() : 0);
    $currentUnit = $isGalleries ? '个图库' : '项素材';
@endphp

@section('content')
    <div class="library-page" data-nav-tone="light">
        <section class="library-shell">
            {{-- 页头：压缩高度，标题与操作先于一切。 --}}
            <header class="library-masthead">
                <div class="library-masthead__text">
                    <h1 class="library-title">媒体库</h1>
                </div>

                @auth
                    @can('create', App\Models\MediaResource::class)
                        <a href="{{ route('media.create') }}" class="library-btn library-btn--primary library-masthead__action">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                            上传素材
                        </a>
                    @endcan
                @endauth
            </header>

            {{-- 视图切换：只带 q/tag，丢弃 page、类型与归档状态。 --}}
            <div class="library-viewbar">
                <nav class="library-tabs" aria-label="媒体视图">
                    <a href="{{ $galleriesTabUrl }}"
                       @if ($isGalleries) aria-current="page" @endif
                       class="library-tab{{ $isGalleries ? ' is-active' : '' }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A1.5 1.5 0 0 0 21.75 19.5V4.5A1.5 1.5 0 0 0 20.25 3H3.75A1.5 1.5 0 0 0 2.25 4.5v15A1.5 1.5 0 0 0 3.75 21Z"/></svg>
                        图库
                        @if ($isGalleries)
                            <span class="library-tab__count">{{ number_format($currentCount) }}</span>
                        @endif
                    </a>
                    <a href="{{ $photosTabUrl }}"
                       @if (! $isGalleries) aria-current="page" @endif
                       class="library-tab{{ ! $isGalleries ? ' is-active' : '' }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A1.5 1.5 0 0 0 21.75 19.5V4.5A1.5 1.5 0 0 0 20.25 3H3.75A1.5 1.5 0 0 0 2.25 4.5v15A1.5 1.5 0 0 0 3.75 21Z"/></svg>
                        全部素材
                        @if (! $isGalleries)
                            <span class="library-tab__count">{{ number_format($currentCount) }}</span>
                        @endif
                    </a>
                </nav>

                <p class="library-viewbar__meta">
                    当前视图 · {{ $isGalleries ? '图库' : '全部素材' }}
                    <span aria-hidden="true">/</span>
                    {{ number_format($currentCount) }} {{ $currentUnit }}
                </p>
            </div>

            @if ($isGalleries)
                {{-- 图库模式 --}}
                <x-library.search-filters
                    :action="route('media.index')"
                    :keyword="$keyword"
                    :selected-tag="$selectedTag"
                    :hidden="['view' => 'galleries']"
                    :reset-url="$galleryResetUrl"
                    scope-hint="搜索范围：图库（图库名称、描述与图库标签）；标签为精确匹配。"
                    id-prefix="media-gallery-filters"
                    form-label="搜索图库"
                    search-label="搜索图库"
                    search-placeholder="搜索图库名称、描述或标签…"
                    tag-label="图库标签（精确匹配）"
                    tag-placeholder="输入完整图库标签…"
                />

                @if (! $galleries->isEmpty() || $hasActiveFilters)
                    <x-library.results-summary
                        :total="$galleries->total()"
                        unit="个图库"
                        :keyword="$keyword"
                        :selected-tag="$selectedTag"
                        route-name="media.index"
                        :base-query="['view' => 'galleries']"
                        :reset-url="$galleryResetUrl"
                    />
                @endif

                @if ($galleries->isEmpty())
                    @if ($hasActiveFilters)
                        <x-library.empty-state
                            title="没有符合条件的图库"
                            description="当前关键词或标签没有匹配到图库。可以调整筛选条件，或直接清除全部筛选。"
                            :reset-url="$galleryResetUrl"
                            reset-label="清除全部筛选"
                        />
                    @else
                        <x-library.empty-state
                            title="图库尚未发布"
                            description="暂时没有可浏览的图库。你仍可以查看全部素材。"
                            :action-url="route('media.index', ['view' => 'photos'])"
                            action-label="浏览全部素材"
                        />
                    @endif
                @else
                    <div class="library-gallery-grid">
                        @foreach ($galleries as $gallery)
                            <x-library.gallery-card :gallery="$gallery" />
                        @endforeach
                    </div>
                    <div class="library-pagination">{{ $galleries->links() }}</div>
                @endif
            @else
                {{-- 全部素材模式 --}}
                <x-library.search-filters
                    :action="route('media.index')"
                    :keyword="$keyword"
                    :selected-tag="$selectedTag"
                    :type="$type"
                    :types="$types"
                    :show-type="true"
                    :hidden="$photoBaseQuery"
                    :reset-url="$photoResetUrl"
                    scope-hint="搜索范围：全部素材（标题、描述、素材标签、文件名与相机；另可按署名、活动地点或拍摄日期，如 2026-10-08 查找）；关键词与标签为组合筛选，标签为精确匹配。"
                    id-prefix="media-asset-filters"
                    form-label="搜索全部素材"
                    search-label="搜索素材"
                    search-placeholder="搜索标题、标签、署名、地点或日期…"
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
                                route-name="media.index"
                                :base-query="$photoBaseQuery"
                                :reset-url="$photoResetUrl"
                            />
                        @endif

                        @auth
                            @if ($canManageArchived)
                                <nav class="library-archive-nav" aria-label="素材状态">
                                    <a href="{{ $normalStatusUrl }}"
                                       @if (! $showingArchived) aria-current="page" @endif
                                       class="{{ $showingArchived ? '' : 'is-active' }}">正常素材</a>
                                    <span class="library-archive-nav__divider" aria-hidden="true">|</span>
                                    <a href="{{ $archivedStatusUrl }}"
                                       @if ($showingArchived) aria-current="page" @endif
                                       class="{{ $showingArchived ? 'is-active' : '' }}">已归档</a>
                                </nav>
                            @endif
                        @endauth
                    </div>
                @endif

                @if ($resources->isEmpty())
                    @if ($hasActiveFilters)
                        <x-library.empty-state
                            title="没有符合条件的素材"
                            description="当前关键词、标签或类型没有匹配到素材。请调整筛选条件，或直接清除全部筛选。"
                            :reset-url="$photoResetUrl"
                            reset-label="清除全部筛选"
                        />
                    @elseif ($showingArchived)
                        <x-library.empty-state
                            title="暂无已归档素材"
                            description="当前没有已归档的素材。可以返回正常素材列表继续浏览。"
                            :action-url="route('media.index', ['view' => 'photos'])"
                            action-label="查看正常素材"
                        />
                    @else
                        @guest
                            <x-library.empty-state
                                title="媒体库暂时没有素材"
                                description="暂时没有可浏览的素材。可以先浏览图库，登录后还可查看大图预览并按权限下载。"
                                :action-url="route('media.index', ['view' => 'galleries'])"
                                action-label="浏览图库"
                                :secondary-url="route('login')"
                                secondary-label="登录"
                            />
                        @else
                            @can('create', App\Models\MediaResource::class)
                                <x-library.empty-state
                                    title="媒体库暂时没有素材"
                                    description="暂时没有可浏览的素材。可以上传第一项素材，或先浏览图库。"
                                    :action-url="route('media.create')"
                                    action-label="上传素材"
                                    :secondary-url="route('media.index', ['view' => 'galleries'])"
                                    secondary-label="浏览图库"
                                />
                            @else
                                <x-library.empty-state
                                    title="媒体库暂时没有素材"
                                    description="暂时没有可浏览的素材。可以先浏览图库，稍后再回来查看。"
                                    :action-url="route('media.index', ['view' => 'galleries'])"
                                    action-label="浏览图库"
                                />
                            @endcan
                        @endguest
                    @endif
                @else
                    <div class="library-asset-grid">
                        @foreach ($resources as $resource)
                            <x-library.resource-card
                                :resource="$resource"
                                :archived-context="$showingArchived"
                            />
                        @endforeach
                    </div>
                    <div class="library-pagination">{{ $resources->links() }}</div>
                @endif

                @guest
                    <div class="library-guest-note">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"/></svg>
                        <span>当前为游客模式，仅可浏览缩略图。<a href="{{ route('login') }}">登录</a>后按账号权限查看预览与下载素材。</span>
                    </div>
                @endguest
            @endif
        </section>
    </div>
@endsection
