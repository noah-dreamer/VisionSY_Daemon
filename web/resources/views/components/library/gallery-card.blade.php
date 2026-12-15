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
    $galleryTags = $gallery->tagList();
@endphp

<article class="library-gallery-card" aria-labelledby="{{ $titleId }}">
    <a href="{{ $galleryUrl }}"
       class="library-gallery-card__media"
       aria-label="{{ $gallery->name }}，{{ (int) $gallery->media_resources_count }} 项素材">
        <span class="library-gallery-card__cover">
            @if ($coverCount >= 4)
                {{-- 至少 4 张可用缩略图时使用 2x2 拼图。 --}}
                <span class="library-gallery-card__mosaic grid h-full w-full grid-cols-2 grid-rows-2 gap-px bg-ink-200">
                    @foreach ($coverItems->take(4) as $item)
                        <img src="{{ $item['thumbnail_url'] }}"
                             alt="{{ $item['title'] ?? $gallery->name }}"
                             loading="lazy"
                             decoding="async"
                             class="library-gallery-card__image">
                    @endforeach
                </span>
            @elseif ($coverCount > 0)
                @php $item = $coverItems->first(); @endphp
                <img src="{{ $item['thumbnail_url'] }}"
                     alt="{{ $item['title'] ?? $gallery->name }} 封面"
                     loading="lazy"
                     decoding="async"
                     class="library-gallery-card__image">
            @else
                <span class="library-gallery-card__empty">
                    <svg class="library-gallery-card__empty-art" viewBox="0 0 640 480" preserveAspectRatio="xMidYMid slice" fill="none" aria-hidden="true" focusable="false">
                        <rect width="640" height="480" fill="#2354eb"/>
                        <path d="M0 386 386 0h254v480H0Z" fill="#1b46cf"/>
                        <path d="M0 480V224L224 0h156L0 380Z" fill="#163bb4" opacity=".72"/>
                        <g transform="translate(402 214) rotate(-12)">
                            <rect x="-156" y="-100" width="312" height="200" rx="20" fill="#2c5df2"/>
                            <rect x="-120" y="-66" width="240" height="132" rx="11" fill="#12308f"/>
                            <circle cx="0" cy="0" r="46" stroke="#f5f7fc" stroke-width="5"/>
                            <path d="M0-46 40 0M62 0 0 40M0 46-40 0M-62 0 0-40" stroke="#f5f7fc" stroke-width="4" stroke-linecap="round" opacity=".88"/>
                            <circle cx="0" cy="0" r="7" fill="#d5fc64"/>
                        </g>
                        <g transform="translate(164 318) rotate(8)">
                            <rect x="-124" y="-64" width="248" height="128" rx="14" fill="#f5f7fc" opacity=".13"/>
                            <rect x="-124" y="-64" width="248" height="128" rx="14" stroke="#f5f7fc" stroke-width="2" opacity=".5"/>
                        </g>
                        <path d="M48 48h44M48 48v44M592 48h-44M592 48v44M48 432h44M48 432v-44M592 432h-44M592 432v-44"
                              stroke="#f5f7fc" stroke-width="5" stroke-linecap="square" opacity=".9"/>
                    </svg>
                    <span class="library-gallery-card__empty-tag">暂无可用封面</span>
                </span>
            @endif
        </span>

        <span class="library-gallery-card__scrim" aria-hidden="true"></span>

        <span class="library-media-label library-gallery-card__count">
            <span class="library-gallery-card__count-dot" aria-hidden="true"></span>{{ (int) $gallery->media_resources_count }} 项素材
        </span>

        @if ($showScanStatus && $gallery->scan_status !== 'completed')
            <span class="library-media-label library-media-label--scan library-media-label--right">
                {{ \App\Enums\ScanStatus::tryFrom($gallery->scan_status)?->label() ?? '待扫描' }}
            </span>
        @endif

        <div class="library-gallery-card__overlay">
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

            <h3 id="{{ $titleId }}" class="library-gallery-card__heading">
                <span class="library-gallery-card__title" title="{{ $gallery->name }}">{{ $gallery->name }}</span>
            </h3>

            @if ($gallery->description)
                <p class="library-gallery-card__description">{{ $gallery->description }}</p>
            @endif
        </div>
    </a>

    @if ($galleryTags !== [])
        <div class="library-gallery-card__body">
            <x-library.tag-chips
                :tags="$galleryTags"
                route-name="media.galleries.index"
                label="图库标签"
                class="library-card-tags"
            />
        </div>
    @endif
</article>
