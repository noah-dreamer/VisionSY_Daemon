@extends('layouts.app')

@section('title', '图库 · VisionSY')

@php
    $keyword = trim((string) ($keyword ?? request()->query('q', '')));
    $selectedTag = trim((string) ($selectedTag ?? request()->query('tag', '')));
    $resetUrl = route('media.galleries.index');
    $hasActiveFilters = $keyword !== '' || $selectedTag !== '';
@endphp

@section('content')
<section class="library-page">
    <div class="library-shell">
        @include('media._toolbar', ['isGalleries'=>true])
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
            <div class="library-gallery-grid">
                @foreach ($galleries as $gallery)
                    <x-library.gallery-card :gallery="$gallery" :show-scan-status="true" />
                @endforeach
            </div>
            <div>{{ $galleries->links() }}</div>
        @endif
    </div>
</section>
@endsection
