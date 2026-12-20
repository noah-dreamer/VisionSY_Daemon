@props([
    'tags' => [],
    'routeName' => 'media.index',
    'routeParams' => [],
    'extraQuery' => [],
    'label' => '标签',
    'showLabel' => true,
    'visibleCount' => 3,
])

@php
    $normalizedTags = collect(is_array($tags) ? $tags : (array) $tags)
        ->map(static fn ($tag) => trim((string) $tag))
        ->filter(static fn ($tag) => $tag !== '')
        ->unique()
        ->values()
        ->all();

    $visibleTags = array_slice($normalizedTags, 0, max(0, (int) $visibleCount));
    $remainingTags = array_slice($normalizedTags, max(0, (int) $visibleCount));

    $tagUrl = static function (string $tag) use ($routeName, $routeParams, $extraQuery): string {
        return route($routeName, array_merge($routeParams, ['tag' => $tag], $extraQuery));
    };
@endphp

@if (count($normalizedTags) > 0)
    <div {{ $attributes->merge(['class' => 'library-tag-chips']) }}>
        @if ($showLabel)
            <p class="library-tag-chips__label">{{ $label }}</p>
        @endif

        <ul class="library-tag-chips__list" aria-label="{{ $label }}">
            @foreach ($visibleTags as $tag)
                <li class="library-tag-chips__item">
                    <a href="{{ $tagUrl($tag) }}"
                       class="library-tag"
                       title="{{ $tag }}"
                       aria-label="{{ $label }}：{{ $tag }}，按此标签精确筛选">
                        <span class="library-tag__text">{{ $tag }}</span>
                    </a>
                </li>
            @endforeach

            @if (count($remainingTags) > 0)
                <li class="library-tag-chips__item">
                    <details class="library-tag-more">
                        <summary class="library-tag library-tag--more">
                            另有 {{ count($remainingTags) }} 个{{ $label }}
                            <span aria-hidden="true">＋</span>
                        </summary>
                        <ul class="library-tag-chips__list library-tag-chips__list--more" aria-label="{{ $label }}（更多）">
                            @foreach ($remainingTags as $tag)
                                <li class="library-tag-chips__item">
                                    <a href="{{ $tagUrl($tag) }}"
                                       class="library-tag"
                                       title="{{ $tag }}"
                                       aria-label="{{ $label }}：{{ $tag }}，按此标签精确筛选">
                                        <span class="library-tag__text">{{ $tag }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                </li>
            @endif
        </ul>
    </div>
@endif
