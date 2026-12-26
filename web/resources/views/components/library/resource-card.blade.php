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
    $displayTitle = trim((string) $resource->title) !== '' ? $resource->title : ($resource->original_name ?: '未命名作品');
    $ratio = $resource->width > 0 && $resource->height > 0 ? $resource->width / $resource->height : 1.5;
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
         data-media-library-card data-ratio="{{ $ratio }}" style="--ratio:{{ $ratio }}"
         data-media-library-resource-id="{{ $resource->id }}">
    <a href="{{ $resourceUrl }}"
       data-media-library-card-link="cover"
       class="library-resource-card__media"
       aria-label="{{ $displayTitle }}">
        @if ($resource->has_thumb)
            <img src="{{ route('media.thumb', $resource) }}"
                 alt="" style="view-transition-name:vs-media-{{ $resource->id }}"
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

        @if($isVideo || $resource->type->value !== 'image')
        <span class="library-media-label{{ $isVideo ? ' library-media-label--signal' : '' }}">

            {{ $isVideo ? '视频静帧' : $typeLabel }}
        </span>
        @endif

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
               title="{{ $displayTitle }}">
                {{ $displayTitle }}
            </a>
        </h3>

        <details class="photo-meta" data-floating>
            <summary aria-label="查看 {{ $displayTitle }} 的署名和供稿信息"
                     title="{{ $publicCredit !== '' ? '署名：'.$publicCredit : '供稿人：'.($resource->uploader?->display_name ?? '未记录') }}">
                <span class="vs-contributor">
                    @if ($publicCredit !== '')
                        {{ $publicCredit }}
                    @elseif ($resource->uploader)
                        供稿 {{ $resource->uploader->display_name }}
                    @else
                        查看信息
                    @endif
                </span>
            </summary>
            <div class="filter-sheet">
                <strong>{{ $displayTitle }}</strong>
                <p>供稿人 {{ $resource->uploader?->display_name ?? '未记录' }}</p>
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
        </details>
    </div>
</article>
