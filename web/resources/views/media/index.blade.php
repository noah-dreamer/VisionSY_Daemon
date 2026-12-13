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
@endphp

@section('content')
    <section class="shell py-6 sm:py-10">
        <div class="mx-auto max-w-6xl space-y-8">

            {{-- 页头 --}}
            <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="meta-label mb-2">CAMPUS MEDIA LIBRARY</p>
                    <h1 class="h-page text-ink-950">媒体库</h1>
                    <p class="mt-2 prose-muted">
                        统一归档、分级取用。列表与预览均为带水印压缩图，原图按角色权限开放下载。
                    </p>
                </div>
                @auth
                    @can('create', App\Models\MediaResource::class)
                        <a href="{{ route('media.create') }}" class="btn-primary shrink-0">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                            上传素材
                        </a>
                    @endcan
                @endauth
            </div>

            {{-- 视图切换：只带 q/tag，丢弃 page、类型与归档状态 --}}
            <nav class="flex flex-wrap items-center gap-2 sm:gap-3" aria-label="媒体视图">
                <a href="{{ $galleriesTabUrl }}"
                   @if ($isGalleries) aria-current="page" @endif
                   class="inline-flex min-h-10 items-center rounded-lg px-4 py-2 text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/60 focus-visible:ring-offset-2 {{ $isGalleries ? 'bg-brand-600 text-white shadow-sm' : 'bg-ink-100 text-ink-600 hover:bg-ink-200' }}">
                    <svg class="mr-1.5 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A1.5 1.5 0 0 0 21.75 19.5V4.5A1.5 1.5 0 0 0 20.25 3H3.75A1.5 1.5 0 0 0 2.25 4.5v15A1.5 1.5 0 0 0 3.75 21Z"/></svg>
                    图库
                </a>
                <a href="{{ $photosTabUrl }}"
                   @if (! $isGalleries) aria-current="page" @endif
                   class="inline-flex min-h-10 items-center rounded-lg px-4 py-2 text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/60 focus-visible:ring-offset-2 {{ ! $isGalleries ? 'bg-brand-600 text-white shadow-sm' : 'bg-ink-100 text-ink-600 hover:bg-ink-200' }}">
                    <svg class="mr-1.5 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A1.5 1.5 0 0 0 21.75 19.5V4.5A1.5 1.5 0 0 0 20.25 3H3.75A1.5 1.5 0 0 0 2.25 4.5v15A1.5 1.5 0 0 0 3.75 21Z"/></svg>
                    全部素材
                </a>
            </nav>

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
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($galleries as $gallery)
                            <x-library.gallery-card :gallery="$gallery" />
                        @endforeach
                    </div>
                    <div>{{ $galleries->links() }}</div>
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
                    search-placeholder="搜索标题、描述、标签、文件名、署名、地点或日期（如 2026-10-08）…"
                    tag-label="素材标签（精确匹配）"
                    tag-placeholder="输入完整素材标签…"
                />

                @auth
                    @if ($canManageArchived)
                        <div class="flex flex-wrap items-center gap-3 text-sm">
                            <a href="{{ $normalStatusUrl }}"
                               class="{{ $showingArchived ? 'text-ink-500 hover:text-ink-900' : 'font-semibold text-brand-600' }}">正常素材</a>
                            <span class="text-ink-200" aria-hidden="true">|</span>
                            <a href="{{ $archivedStatusUrl }}"
                               class="{{ $showingArchived ? 'font-semibold text-brand-600' : 'text-ink-500 hover:text-ink-900' }}">已归档</a>
                        </div>
                    @endif
                @endauth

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
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                        @foreach ($resources as $resource)
                            <x-library.resource-card
                                :resource="$resource"
                                :archived-context="$showingArchived"
                            />
                        @endforeach
                    </div>
                    <div>{{ $resources->links() }}</div>
                @endif

                @guest
                    <div class="alert-info">
                        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"/></svg>
                        <span>当前为游客模式，仅可浏览缩略图。<a href="{{ route('login') }}" class="font-medium text-brand-700 underline underline-offset-2">登录</a>后可查看大图预览并按权限下载素材。</span>
                    </div>
                @endguest
            @endif
        </div>
    </section>
@endsection
