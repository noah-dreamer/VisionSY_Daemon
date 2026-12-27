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
       class="library-gallery-card__media" data-covers="{{ $coverCount }}"
       aria-label="{{ $gallery->name }}，{{ (int) $gallery->media_resources_count }} 项素材">
        @if ($coverCount >= 4)
            {{-- 至少 4 张可用缩略图时使用 四图拼版。 --}}
            <div class="library-gallery-card__mosaic">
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
                <svg viewBox="0 0 80 62" width="76" height="60" fill="none" aria-hidden="true">
                    <path d="M9 11a3 3 0 0 1 3-3h20l8 8h28a3 3 0 0 1 3 3v35H9Z" fill="#cfcfca"/>
                    <path d="m16 20 45-6 4 31-45 6Z" fill="#ecece9" stroke="#bdbdb8"/>
                    <path d="M5 25h70l-4 28a3 3 0 0 1-3 3H12a3 3 0 0 1-3-3Z" fill="#f9f9f6" stroke="#bdbdb8"/>
                    <path d="M32 40h16" stroke="#989893" stroke-width="2"/>
                </svg>
                <span>{{ $gallery->media_resources_count ? '暂无可用封面' : '空图库' }}</span>
                @if(!$gallery->media_resources_count)<span class="sr-only">暂无可用封面</span>@endif
            </span>
        @endif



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

        </div>

        <h3 id="{{ $titleId }}" class="min-w-0">
            <a href="{{ $galleryUrl }}"
               class="library-gallery-card__title"
               title="{{ $gallery->name }}">
                {{ $gallery->name }}
            </a>
            <span class="album-count">{{ (int) $gallery->media_resources_count }} 项</span>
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
