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
    $isVideo = $resource->type->value === 'video';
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

    if ($isVideo && $durationSeconds > 0) {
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

<article class="library-resource-card"
         aria-labelledby="{{ $titleId }}"
         data-media-library-card
         data-media-library-resource-id="{{ $resource->id }}">
    <a href="{{ $resourceUrl }}"
       data-media-library-card-link="cover"
       class="library-resource-card__media"
       aria-label="{{ $resource->title }}">
        @if ($resource->has_thumb)
            <img src="{{ route('media.thumb', $resource) }}"
                 alt=""
                 loading="lazy"
                 decoding="async"
                 class="library-resource-card__image">
        @else
            <span class="library-resource-card__placeholder">
                <span class="library-resource-card__placeholder-rule" aria-hidden="true"></span>
                <span class="library-resource-card__placeholder-ext">.{{ $resource->original_ext }}</span>
                <span class="library-resource-card__placeholder-text">暂无缩略图</span>
            </span>
        @endif

        <span class="library-media-label{{ $isVideo ? ' library-media-label--signal' : '' }}">
            @if ($isVideo)<span class="library-media-label__dot" aria-hidden="true"></span>@endif
            {{ $typeLabel }}
        </span>

        @if ($isArchived)
            <span class="library-media-label library-media-label--muted library-media-label--right">已归档</span>
        @endif

        @if ($showRaw && $resource->is_raw)
            <span class="library-media-label library-media-label--raw">RAW</span>
        @endif
    </a>

    <div class="library-resource-card__body">
        <h3 id="{{ $titleId }}" class="min-w-0">
            <a href="{{ $resourceUrl }}"
               data-media-library-card-link="title"
               class="library-resource-card__title"
               title="{{ $resource->title }}">
                {{ $resource->title }}
            </a>
        </h3>

        @if ($publicCredit !== '' || $effectiveShotDate !== null)
            <p class="library-resource-card__byline">
                @if ($publicCredit !== '')
                    <span class="library-resource-card__credit" title="署名：{{ $publicCredit }}">署名：{{ $publicCredit }}</span>
                @endif
                @if ($publicCredit !== '' && $effectiveShotDate !== null)
                    <span class="library-resource-card__separator" aria-hidden="true">·</span>
                @endif
                @if ($effectiveShotDate !== null)
                    <time datetime="{{ $effectiveShotDate->format('Y-m-d') }}">{{ $effectiveShotDate->format('Y-m-d') }}</time>
                @endif
            </p>
        @endif

        @if ($cardFacts !== [])
            <p class="library-resource-card__facts">
                @foreach ($cardFacts as $fact)
                    <span>{{ $fact }}</span>
                @endforeach
            </p>
        @endif

        <x-library.tag-chips
            :tags="$resource->tagList()"
            :route-name="$tagRouteName"
            :route-params="$tagRouteParams"
            :extra-query="$tagExtraQuery"
            label="素材标签"
            class="library-card-tags"
        />
    </div>
</article>
