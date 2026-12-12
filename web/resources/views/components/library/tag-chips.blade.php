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

    $chipClasses = 'inline-flex min-h-8 max-w-full min-w-0 items-center rounded-full bg-ink-100 px-2.5 py-1 text-xs font-medium text-ink-600 ring-1 ring-inset ring-ink-300/40 transition break-words [overflow-wrap:anywhere] hover:bg-brand-50 hover:text-brand-700 hover:ring-brand-600/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/60 focus-visible:ring-offset-2';
@endphp

@if (count($normalizedTags) > 0)
    <div {{ $attributes->merge(['class' => 'mt-3 min-w-0']) }}>
        @if ($showLabel)
            <p class="mb-1 text-xs font-medium text-ink-500">{{ $label }}</p>
        @endif

        <ul class="flex min-w-0 max-w-full flex-wrap gap-1.5" aria-label="{{ $label }}">
            @foreach ($visibleTags as $tag)
                <li class="min-w-0 max-w-full">
                    <a href="{{ $tagUrl($tag) }}"
                       class="{{ $chipClasses }}"
                       title="{{ $tag }}"
                       aria-label="{{ $label }}：{{ $tag }}，按此标签精确筛选">
                        <span class="min-w-0 break-words [overflow-wrap:anywhere]">{{ $tag }}</span>
                    </a>
                </li>
            @endforeach

            @if (count($remainingTags) > 0)
                <li class="min-w-0 max-w-full">
                    <details class="group/tags min-w-0">
                        <summary class="inline-flex min-h-8 cursor-pointer list-none items-center gap-1 rounded-full border border-dashed border-ink-300 bg-white px-2.5 py-1 text-xs font-medium text-ink-500 transition hover:border-brand-300 hover:text-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/60 focus-visible:ring-offset-2">
                            另有 {{ count($remainingTags) }} 个{{ $label }}
                            <span aria-hidden="true">＋</span>
                        </summary>
                        <ul class="mt-1.5 flex min-w-0 max-w-full flex-wrap gap-1.5" aria-label="{{ $label }}（更多）">
                            @foreach ($remainingTags as $tag)
                                <li class="min-w-0 max-w-full">
                                    <a href="{{ $tagUrl($tag) }}"
                                       class="{{ $chipClasses }}"
                                       title="{{ $tag }}"
                                       aria-label="{{ $label }}：{{ $tag }}，按此标签精确筛选">
                                        <span class="min-w-0 break-words [overflow-wrap:anywhere]">{{ $tag }}</span>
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
