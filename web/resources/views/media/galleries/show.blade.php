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
            @include('media._toolbar', ['album'=>$gallery])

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
