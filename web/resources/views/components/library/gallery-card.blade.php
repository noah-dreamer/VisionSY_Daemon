@props([
    'gallery',
    'showScanStatus' => false,
])

@php
    $galleryUrl = route('media.galleries.show', $gallery);
    $titleId = 'gallery-card-title-'.$gallery->id;

    $coverItems = collect(is_array($gallery->cover_items ?? null) ? $gallery->cover_items : [])
        ->filter(fn ($item) => is_array($item) && ! empty($item['thumbnail_url']))
        ->values();

    // 兼容未经过 GalleryCoverService 装饰的旧调用方：仍可展示合法的手动封面。
    if ($coverItems->isEmpty() && ($gallery->cover_mode ?? null) === null && $gallery->coverResource) {
        $manualCover = $gallery->coverResource;

        if ($gallery->acceptsCoverResource($manualCover)) {
            $coverItems = collect([[
                'id' => $manualCover->id,
                'title' => $manualCover->title,
                'thumbnail_url' => route('media.thumb', $manualCover),
            ]]);
        }
    }

    $coverCount = $coverItems->count();
@endphp

<article class="library-gallery-card" aria-labelledby="{{ $titleId }}">
    <a href="{{ $galleryUrl }}"
       class="library-gallery-card__media"
       aria-label="{{ $gallery->name }}，{{ (int) $gallery->media_resources_count }} 项素材">
        @if ($coverCount >= 4)
            {{-- 至少 4 张可用缩略图时使用 2x2 拼图。 --}}
            <div class="library-gallery-card__mosaic grid h-full w-full grid-cols-2 grid-rows-2 gap-px bg-ink-200">
                @foreach ($coverItems->take(4) as $item)
                    <img src="{{ $item['thumbnail_url'] }}"
                         alt="{{ $item['title'] ?? $gallery->name }}"
                         loading="lazy"
                         decoding="async"
                         class="library-gallery-card__image">
                @endforeach
            </div>
        @elseif ($coverCount > 0)
            @php $item = $coverItems->first(); @endphp
            <img src="{{ $item['thumbnail_url'] }}"
                 alt="{{ $item['title'] ?? $gallery->name }} 封面"
                 loading="lazy"
                 decoding="async"
                 class="library-gallery-card__image">
        @else
            <span class="library-gallery-card__empty">
                <span class="library-gallery-card__empty-rule" aria-hidden="true"></span>
                <span class="library-media-label library-media-label--muted">暂无可用封面</span>
            </span>
        @endif

        <span class="library-media-label library-gallery-card__count">
            {{ (int) $gallery->media_resources_count }} 项素材
        </span>

        @if ($showScanStatus && $gallery->scan_status !== 'completed')
            <span class="library-media-label library-media-label--scan library-media-label--right">
                {{ \App\Enums\ScanStatus::tryFrom($gallery->scan_status)?->label() ?? '待扫描' }}
            </span>
        @endif
    </a>

    <div class="library-gallery-card__body">
        <div class="library-gallery-card__meta">
            @if ($gallery->event_started_at)
                <time datetime="{{ $gallery->event_started_at->format('Y-m-d') }}">{{ $gallery->event_started_at->format('Y-m-d') }}</time>
                @if ($gallery->event_ended_at)
                    <span aria-hidden="true">—</span>
                    <time datetime="{{ $gallery->event_ended_at->format('Y-m-d') }}">{{ $gallery->event_ended_at->format('Y-m-d') }}</time>
                @endif
            @endif
            @if ($gallery->storageSource)
                @if ($gallery->event_started_at)<span aria-hidden="true">·</span>@endif
                <span class="library-gallery-card__source">{{ $gallery->storageSource->name }}</span>
            @endif
        </div>

        <h3 id="{{ $titleId }}" class="min-w-0">
            <a href="{{ $galleryUrl }}"
               class="library-gallery-card__title"
               title="{{ $gallery->name }}">
                {{ $gallery->name }}
            </a>
        </h3>

        @if ($gallery->description)
            <p class="library-gallery-card__description">{{ $gallery->description }}</p>
        @endif

        <x-library.tag-chips
            :tags="$gallery->tagList()"
            route-name="media.galleries.index"
            label="图库标签"
            class="library-card-tags"
        />
    </div>
</article>
