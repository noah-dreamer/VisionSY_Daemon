@extends('layouts.app')

@section('title', '素材库 · VisionSY')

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

    if (request('mine') === '1') $photoBaseQuery['mine'] = '1';
    $photoResetUrl = route('media.index', $photoBaseQuery);
    $galleryResetUrl = route('media.index', ['view' => 'galleries']);

    $selectedType = collect($types)->first(static fn ($typeOption) => $typeOption->value === $type);
    $typeLabel = $selectedType?->label();

@endphp

@section('content')
    <div class="library-page" data-nav-tone="light">
        <section class="library-shell">
            @include('media._toolbar')
            @if ($isGalleries)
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
                    <x-library.pagination :items="$galleries"/>
                @endif
            @else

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
                    <x-library.pagination :items="$resources"/>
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
