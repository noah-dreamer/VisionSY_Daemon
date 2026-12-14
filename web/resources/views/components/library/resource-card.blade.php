@props([
    'resource',
    'gallery' => null,
    'archivedContext' => false,
    'showRaw' => false,
])

@php
    // Preserve the exact library listing (all-photos filters or the current
    // gallery) so detail -> edit -> update can return to the same results.
    $returnTo = \App\Support\LibraryNavigation::returnUrl(request()->getRequestUri());
    $resourceUrl = route('media.show', ['resource' => $resource, 'return_to' => $returnTo]);
    $titleId = 'resource-card-title-'.$resource->id;

    $inGallery = $gallery !== null;

    $tagRouteName = $inGallery ? 'media.galleries.show' : 'media.index';
    $tagRouteParams = $inGallery ? ['gallery' => $gallery] : [];
    $tagExtraQuery = array_filter(
        $inGallery
            ? ['status' => $archivedContext ? 'archived' : null]
            : ['view' => 'photos', 'status' => $archivedContext ? 'archived' : null],
        static fn ($value) => $value !== null && $value !== ''
    );

    $typeLabel = $resource->type->label();
    $isArchived = $resource->status->value === 'archived';
    // 选片所需的公开信息：人工署名与有效拍摄日期（校正优先，否则 taken_at）。
    $publicCredit = trim((string) $resource->credit);
    $effectiveShotDate = $resource->effectiveShotDate();

    // 第二行只展示有值的拍摄事实，避免与上行有效日期混淆或堆叠占位符。
    $cardFacts = [];

    if (trim((string) ($resource->venue ?? '')) !== '') {
        $cardFacts[] = '活动地点：'.trim((string) $resource->venue);
    }

    $durationSeconds = $resource->duration_seconds !== null
        ? (int) round((float) $resource->duration_seconds)
        : 0;

    if ($resource->type->value === 'video' && $durationSeconds > 0) {
        $cardFacts[] = '时长：'.($durationSeconds >= 3600
            ? gmdate('H:i:s', $durationSeconds)
            : gmdate('i:s', $durationSeconds));
    }

    if ((int) ($resource->width ?? 0) > 0 && (int) ($resource->height ?? 0) > 0) {
        $cardFacts[] = ((int) $resource->width).'×'.((int) $resource->height);
    }

    if ((int) ($resource->size_bytes ?? 0) > 0) {
        $cardFacts[] = $resource->humanSize();
    }
@endphp

<article class="card card-hover group flex min-w-0 flex-col overflow-hidden"
         aria-labelledby="{{ $titleId }}"
         data-media-library-card
         data-media-library-resource-id="{{ $resource->id }}">
    <a href="{{ $resourceUrl }}"
       data-media-library-card-link="cover"
       class="relative block aspect-[4/3] min-w-0 overflow-hidden bg-ink-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/60 focus-visible:ring-inset">
        @if ($resource->has_thumb)
            <img src="{{ route('media.thumb', $resource) }}"
                 alt="{{ $resource->title }}"
                 loading="lazy"
                 decoding="async"
                 class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
        @else
            <div class="flex h-full w-full flex-col items-center justify-center gap-2 text-ink-400">
                <svg class="h-9 w-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    @if ($resource->type->value === 'video')
                        <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z"/>
                    @else
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/>
                    @endif
                </svg>
                <span class="font-meta text-xs uppercase tracking-widest">.{{ $resource->original_ext }}</span>
            </div>
        @endif

        <span class="absolute left-2.5 top-2.5 badge-blue">{{ $typeLabel }}</span>

        @if ($isArchived)
            <span class="absolute right-2.5 top-2.5 badge-gray">已归档</span>
        @endif

        @if ($showRaw && $resource->is_raw)
            <span class="absolute bottom-2.5 left-2.5 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700">RAW</span>
        @endif
    </a>

    <div class="flex min-w-0 flex-1 flex-col p-4">
        <h3 id="{{ $titleId }}" class="min-w-0">
            <a href="{{ $resourceUrl }}"
               data-media-library-card-link="title"
               class="break-words text-sm font-semibold text-ink-950 [overflow-wrap:anywhere] transition hover:text-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/60 focus-visible:ring-offset-2">
                {{ $resource->title }}
            </a>
        </h3>

        @if ($publicCredit !== '' || $effectiveShotDate !== null)
            <p class="mt-1 flex min-w-0 flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-ink-500">
                @if ($publicCredit !== '')
                    <span class="min-w-0 truncate" title="署名：{{ $publicCredit }}">署名：{{ $publicCredit }}</span>
                @endif
                @if ($publicCredit !== '' && $effectiveShotDate !== null)
                    <span aria-hidden="true">·</span>
                @endif
                @if ($effectiveShotDate !== null)
                    <time datetime="{{ $effectiveShotDate->format('Y-m-d') }}">{{ $effectiveShotDate->format('Y-m-d') }}</time>
                @endif
            </p>
        @endif

        @if ($cardFacts !== [])
            <p class="mt-1 flex min-w-0 flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-ink-500">
                @foreach ($cardFacts as $fact)
                    <span class="min-w-0 max-w-full break-words [overflow-wrap:anywhere]">{{ $fact }}</span>
                @endforeach
            </p>
        @endif

        <x-library.tag-chips
            :tags="$resource->tagList()"
            :route-name="$tagRouteName"
            :route-params="$tagRouteParams"
            :extra-query="$tagExtraQuery"
            label="素材标签"
        />
    </div>
</article>
