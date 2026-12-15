@extends('layouts.app')

@section('title', '媒体库 · VisionSY')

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
@endphp

@section('content')
    <div class="library-page" data-nav-tone="light">
        <section class="library-shell">
            <header class="library-masthead">
                <div class="library-masthead__text">
                    <x-library.frame-mark class="library-masthead__mark" tone="blue" />
                    <h1 class="library-title">媒体库</h1>
                </div>

                @auth
                    @can('create', App\Models\MediaResource::class)
                        <a href="{{ route('media.create') }}" class="library-btn library-btn--primary library-masthead__action">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                            上传素材
                        </a>
                    @endcan
                @endauth
            </header>

            {{-- 工作台顶栏：视图切换（只带 q/tag，丢弃 page、类型与归档状态）+ 紧凑检索。 --}}
            <div class="library-toolrow">
            <div class="library-viewbar">
                <nav class="library-tabs" aria-label="媒体视图" style="--library-tab-index: {{ $isGalleries ? 0 : 1 }};">
                    <span class="library-tabs__thumb" aria-hidden="true"></span>
                    <a href="{{ $galleriesTabUrl }}"
                       @if ($isGalleries) aria-current="page" @endif
                       class="library-tab{{ $isGalleries ? ' is-active' : '' }}">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A1.5 1.5 0 0 0 21.75 19.5V4.5A1.5 1.5 0 0 0 20.25 3H3.75A1.5 1.5 0 0 0 2.25 4.5v15A1.5 1.5 0 0 0 3.75 21Z"/></svg>
                        图库
                        @if ($isGalleries)
                            <span class="library-tab__count">{{ number_format($currentCount) }}</span>
                        @endif
                    </a>
                    <a href="{{ $photosTabUrl }}"
                       @if (! $isGalleries) aria-current="page" @endif
                       class="library-tab{{ ! $isGalleries ? ' is-active' : '' }}">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 7.5h3l1.5-2.25h6L16.5 7.5h3A1.5 1.5 0 0 1 21 9v9a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 18V9a1.5 1.5 0 0 1 1.5-1.5Z"/><circle cx="12" cy="13.5" r="3.25"/></svg>
                        全部素材
                        @if (! $isGalleries)
                            <span class="library-tab__count">{{ number_format($currentCount) }}</span>
                        @endif
                    </a>
                </nav>
            </div>

            <div class="library-workbench">
                @if ($isGalleries)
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
                @else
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
                @endif
            </div>
            </div>

            @if ($isGalleries)
                {{-- 图库模式 --}}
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
                                route-name="media.index"
                                :base-query="$photoBaseQuery"
                                :reset-url="$photoResetUrl"
                            />

                            <div class="library-indexbar__tools">
                                @auth
                                    @if ($canManageArchived)
                                        <x-library.archive-nav
                                            :showing-archived="$showingArchived"
                                            :normal-url="$normalStatusUrl"
                                            :archived-url="$archivedStatusUrl"
                                        />
                                    @endif
                                @endauth
                                <x-library.density-switch />
                            </div>
                        </div>

                        <div class="library-asset-grid">
                            @foreach ($resources as $resource)
                                <x-library.resource-card
                                    :resource="$resource"
                                    :archived-context="$showingArchived"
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
                                    route-name="media.index"
                                    :base-query="$photoBaseQuery"
                                    :reset-url="$photoResetUrl"
                                />
                            @endif

                            @auth
                                @if ($canManageArchived)
                                    <div class="library-indexbar__tools">
                                        <x-library.archive-nav
                                            :showing-archived="$showingArchived"
                                            :normal-url="$normalStatusUrl"
                                            :archived-url="$archivedStatusUrl"
                                        />
                                    </div>
                                @endif
                            @endauth
                        </div>
                    @endif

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
                @endif

                @guest
                    <div class="library-guest-note">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"/></svg>
                        <span>当前为游客模式，仅可浏览缩略图。<a href="{{ route('login') }}">登录</a>后按账号权限查看预览与下载素材。</span>
                    </div>
                @endguest
            @endif
        </section>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var tabs = document.querySelector('.library-tabs');
    if (!tabs) return;

    var links = Array.prototype.slice.call(tabs.querySelectorAll('.library-tab'));
    var navigating = false;

    tabs.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0
            || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        var link = event.target && typeof event.target.closest === 'function'
            ? event.target.closest('.library-tab')
            : null;

        if (!link || links.indexOf(link) === -1) return;
        if (link.target && link.target.toLowerCase() !== '_self') return;
        if (link.hasAttribute('download')) return;
        if (link.classList.contains('is-active')) return;

        if (navigating) {
            event.preventDefault();
            return;
        }

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        event.preventDefault();
        navigating = true;

        var index = links.indexOf(link);
        tabs.classList.add('is-switching');
        tabs.style.setProperty('--library-tab-index', String(index));

        links.forEach(function (item) {
            var active = item === link;
            item.classList.toggle('is-active', active);

            if (active) {
                item.setAttribute('aria-current', 'page');
            } else {
                item.removeAttribute('aria-current');
            }
        });

        window.setTimeout(function () {
            window.location.assign(link.href);
        }, 220);
    });
})();
</script>
@endpush
