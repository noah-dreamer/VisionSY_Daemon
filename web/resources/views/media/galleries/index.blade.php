@extends('layouts.app')

@section('title', '图库 · VisionSY')

@php
    $keyword = trim((string) ($keyword ?? request()->query('q', '')));
    $selectedTag = trim((string) ($selectedTag ?? request()->query('tag', '')));
    $resetUrl = route('media.galleries.index');
    $hasActiveFilters = $keyword !== '' || $selectedTag !== '';
@endphp

@section('content')
<section class="shell py-6 sm:py-10">
    <div class="mx-auto max-w-6xl space-y-8">
        <div>
            <p class="meta-label mb-2">CAMPUS MEDIA LIBRARY</p>
            <h1 class="h-page text-ink-950">图库</h1>
            <p class="mt-2 prose-muted">按活动浏览照片与视频，选择图库查看全部素材。</p>
        </div>

        <x-library.search-filters
            :action="route('media.galleries.index')"
            :keyword="$keyword"
            :selected-tag="$selectedTag"
            :reset-url="$resetUrl"
            scope-hint="搜索范围：图库列表（图库名称、描述与图库标签）；标签为精确匹配，只筛选图库本身。"
            id-prefix="gallery-list-filters"
            form-label="搜索图库列表"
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
                route-name="media.galleries.index"
                :reset-url="$resetUrl"
            />
        @endif

        @if ($galleries->isEmpty())
            @if ($hasActiveFilters)
                <x-library.empty-state
                    title="没有符合条件的图库"
                    description="当前关键词或标签没有匹配到图库。可以调整筛选条件，或直接清除全部筛选。"
                    :reset-url="$resetUrl"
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
                    <x-library.gallery-card :gallery="$gallery" :show-scan-status="true" />
                @endforeach
            </div>
            <div>{{ $galleries->links() }}</div>
        @endif
    </div>
</section>
@endsection
