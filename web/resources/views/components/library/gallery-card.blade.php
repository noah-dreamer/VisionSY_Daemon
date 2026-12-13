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

<article class="card card-hover group flex min-w-0 flex-col overflow-hidden" aria-labelledby="{{ $titleId }}">
    <a href="{{ $galleryUrl }}"
       class="relative block aspect-[4/3] min-w-0 overflow-hidden bg-ink-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/60 focus-visible:ring-inset">
        @if ($coverCount >= 4)
            {{-- 至少 4 张可用缩略图时使用 2x2 拼图。 --}}
            <div class="grid h-full w-full grid-cols-2 grid-rows-2 gap-px bg-ink-200">
                @foreach ($coverItems->take(4) as $item)
                    <img src="{{ $item['thumbnail_url'] }}"
                         alt="{{ $item['title'] ?? $gallery->name }}"
                         loading="lazy"
                         decoding="async"
                         class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                @endforeach
            </div>
        @elseif ($coverCount > 0)
            @php $item = $coverItems->first(); @endphp
            <img src="{{ $item['thumbnail_url'] }}"
                 alt="{{ $item['title'] ?? $gallery->name }} 封面"
                 loading="lazy"
                 decoding="async"
                 class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
        @else
            <div class="flex h-full w-full flex-col items-center justify-center gap-2 text-ink-300">
                <svg class="h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A1.5 1.5 0 0 0 21.75 19.5V4.5A1.5 1.5 0 0 0 20.25 3H3.75A1.5 1.5 0 0 0 2.25 4.5v15A1.5 1.5 0 0 0 3.75 21Z"/>
                </svg>
                <span class="font-meta text-xs uppercase tracking-widest text-ink-400">暂无可用封面</span>
            </div>
        @endif

        <span class="absolute left-2.5 top-2.5 badge-blue">
            {{ (int) $gallery->media_resources_count }} 项素材
        </span>

        @if ($showScanStatus && $gallery->scan_status !== 'completed')
            <span class="absolute right-2.5 top-2.5 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700">
                {{ \App\Enums\ScanStatus::tryFrom($gallery->scan_status)?->label() ?? '待扫描' }}
            </span>
        @endif
    </a>

    <div class="flex min-w-0 flex-1 flex-col p-4">
        <h3 id="{{ $titleId }}" class="min-w-0">
            <a href="{{ $galleryUrl }}"
               class="break-words text-sm font-semibold text-ink-950 [overflow-wrap:anywhere] transition hover:text-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/60 focus-visible:ring-offset-2">
                {{ $gallery->name }}
            </a>
        </h3>

        <div class="mt-2 flex min-w-0 flex-wrap items-center gap-1.5">
            @if ($gallery->event_started_at)
                <span class="text-xs text-ink-500">{{ $gallery->event_started_at->format('Y-m-d') }}
                    @if ($gallery->event_ended_at) ~ {{ $gallery->event_ended_at->format('Y-m-d') }} @endif</span>
            @endif
            @if ($gallery->storageSource)
                <span class="min-w-0 break-words text-xs text-ink-500 [overflow-wrap:anywhere]">· {{ $gallery->storageSource->name }}</span>
            @endif
        </div>

        @if ($gallery->description)
            <p class="mt-2 break-words text-xs leading-relaxed text-ink-500 [overflow-wrap:anywhere]">{{ $gallery->description }}</p>
        @endif

        <x-library.tag-chips
            :tags="$gallery->tagList()"
            route-name="media.galleries.index"
            label="图库标签"
        />
    </div>
</article>
