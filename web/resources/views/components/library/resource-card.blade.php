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
    $isRaw = $showRaw && $resource->is_raw;

    // 仅图片缩略图参与列表 → 详情的视图过渡；同名只授予本页第一张。
    $viewTransitionName = null;
    if ($resource->type->value === 'image' && $resource->has_thumb) {
        $candidateTransitionName = 'media-resource-'.(int) $resource->id;
        $renderedTransitionNames = request()->attributes->get('library_view_transition_names', []);

        if (! in_array($candidateTransitionName, $renderedTransitionNames, true)) {
            $renderedTransitionNames[] = $candidateTransitionName;
            request()->attributes->set('library_view_transition_names', $renderedTransitionNames);
            $viewTransitionName = $candidateTransitionName;
        }
    }

    // 选片所需的公开信息：人工署名与有效拍摄日期（校正优先，否则 taken_at）。
    $publicCredit = trim((string) $resource->credit);
    $effectiveShotDate = $resource->effectiveShotDate();
    $tags = $resource->tagList();

    // 第二行只展示有值的拍摄事实，避免与上行有效日期混淆或堆叠占位符。
    $cardFacts = [];

    if (trim((string) ($resource->venue ?? '')) !== '') {
        $cardFacts[] = '活动地点：'.trim((string) $resource->venue);
    }

    $durationSeconds = $resource->duration_seconds !== null
        ? (int) round((float) $resource->duration_seconds)
        : 0;
    $durationLabel = null;

    if ($isVideo && $durationSeconds > 0) {
        $durationLabel = $durationSeconds >= 3600
            ? gmdate('H:i:s', $durationSeconds)
            : gmdate('i:s', $durationSeconds);
        $cardFacts[] = '时长：'.$durationLabel;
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
                 class="library-resource-card__image"
                 @if ($viewTransitionName) style="view-transition-name: {{ $viewTransitionName }};" @endif>
        @else
            <span class="library-resource-card__placeholder">
                <x-library.frame-mark class="library-resource-card__placeholder-mark" tone="blue" />
                <span class="library-resource-card__placeholder-ext">.{{ $resource->original_ext }}</span>
                <span class="library-resource-card__placeholder-text">暂无缩略图</span>
            </span>
        @endif

        <span class="library-resource-card__corners" aria-hidden="true">
            <svg class="library-resource-card__corner library-resource-card__corner--tl" viewBox="0 0 20 20" focusable="false">
                <path d="M2 18V2h16"/>
            </svg>
            <svg class="library-resource-card__corner library-resource-card__corner--tr" viewBox="0 0 20 20" focusable="false">
                <path d="M2 2h16v16"/>
            </svg>
            <svg class="library-resource-card__corner library-resource-card__corner--br" viewBox="0 0 20 20" focusable="false">
                <path d="M18 2v16H2"/>
            </svg>
            <svg class="library-resource-card__corner library-resource-card__corner--bl" viewBox="0 0 20 20" focusable="false">
                <path d="M2 2v16h16"/>
            </svg>
        </span>

        <span class="library-media-label{{ $isVideo ? ' library-media-label--signal' : ' library-media-label--still' }}">
            @if ($isVideo)
                <svg viewBox="0 0 12 12" fill="currentColor" aria-hidden="true" focusable="false">
                    <path d="M3.2 1.8v8.4L10 6 3.2 1.8Z"/>
                </svg>
            @endif
            {{ $typeLabel }}
        </span>

        @if ($isArchived)
            <span class="library-media-label library-media-label--muted library-media-label--right">已归档</span>
        @endif

        @if ($isRaw)
            <span class="library-media-label library-media-label--raw">RAW</span>
        @endif

        @if ($durationLabel !== null)
            <span class="library-resource-card__duration" aria-label="时长 {{ $durationLabel }}">
                <svg viewBox="0 0 12 12" fill="currentColor" aria-hidden="true" focusable="false">
                    <path d="M3.2 1.8v8.4L10 6 3.2 1.8Z"/>
                </svg>
                {{ $durationLabel }}
            </span>
        @endif
    </a>

    <div class="library-resource-card__body">
        <h3 id="{{ $titleId }}" class="library-resource-card__heading">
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

        @if ($tags !== [])
            <x-library.tag-chips
                :tags="$tags"
                :route-name="$tagRouteName"
                :route-params="$tagRouteParams"
                :extra-query="$tagExtraQuery"
                label="素材标签"
                :visible-count="2"
                class="library-card-tags"
            />
        @endif

        @if ($cardFacts !== [])
            <p class="library-resource-card__facts">
                @foreach ($cardFacts as $fact)
                    <span>{{ $fact }}</span>
                @endforeach
            </p>
        @endif
    </div>
</article>
