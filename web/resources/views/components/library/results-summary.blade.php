@props([
    'total' => 0,
    'unit' => '项素材',
    'keyword' => '',
    'selectedTag' => '',
    'type' => '',
    'typeLabel' => null,
    'routeName',
    'routeParams' => [],
    'baseQuery' => [],
    'resetUrl' => null,
])

@php
    $keyword = trim((string) $keyword);
    $selectedTag = trim((string) $selectedTag);
    $type = trim((string) ($type ?? ''));

    $buildUrl = static function (array $overrides) use ($routeName, $routeParams, $baseQuery): string {
        $query = array_merge($baseQuery, $overrides);
        unset($query['page']);
        $query = array_filter($query, static fn ($value) => $value !== null && $value !== '');

        return route($routeName, array_merge($routeParams, $query));
    };

    $filters = [];

    if ($keyword !== '') {
        $filters[] = [
            'label' => '关键词',
            'value' => $keyword,
            'url' => $buildUrl(['q' => null, 'tag' => $selectedTag, 'type' => $type]),
        ];
    }

    if ($selectedTag !== '') {
        $filters[] = [
            'label' => '标签',
            'value' => $selectedTag,
            'url' => $buildUrl(['q' => $keyword, 'tag' => null, 'type' => $type]),
        ];
    }

    if ($type !== '') {
        $filters[] = [
            'label' => '类型',
            'value' => $typeLabel ?: $type,
            'url' => $buildUrl(['q' => $keyword, 'tag' => $selectedTag, 'type' => null]),
        ];
    }

    $hasFilters = count($filters) > 0;
@endphp

<div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
    <p class="shrink-0 text-sm text-ink-500" aria-live="polite">
        共 <span class="font-semibold text-ink-900">{{ number_format((int) $total) }}</span> {{ $unit }}@if ($hasFilters)<span class="ml-1 text-xs text-ink-400">（已筛选）</span>@endif
    </p>

    @if ($hasFilters)
        <ul class="flex min-w-0 flex-wrap items-center gap-1.5" aria-label="当前筛选条件">
            @foreach ($filters as $filter)
                <li class="inline-flex min-h-8 max-w-full min-w-0 items-center gap-1 rounded-full bg-ink-100 py-0.5 pl-3 pr-0.5 text-xs text-ink-600 ring-1 ring-inset ring-ink-300/40">
                    <span class="min-w-0 break-words [overflow-wrap:anywhere]">
                        <span class="text-ink-500">{{ $filter['label'] }}：</span>{{ $filter['value'] }}
                    </span>
                    <a href="{{ $filter['url'] }}"
                       class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-ink-500 transition hover:bg-white hover:text-ink-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/60 focus-visible:ring-offset-1"
                       aria-label="移除筛选：{{ $filter['label'] }} {{ $filter['value'] }}">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                        </svg>
                    </a>
                </li>
            @endforeach

            @if ($resetUrl)
                <li>
                    <a href="{{ $resetUrl }}"
                       class="inline-flex min-h-8 items-center rounded-lg px-2 text-xs font-medium text-ink-500 underline decoration-ink-300 underline-offset-2 transition hover:text-ink-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/60 focus-visible:ring-offset-2">
                        清除全部筛选
                    </a>
                </li>
            @endif
        </ul>
    @endif
</div>
