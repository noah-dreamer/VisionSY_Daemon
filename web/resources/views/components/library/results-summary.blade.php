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

<div {{ $attributes->merge(['class' => 'library-results']) }}>
    <p class="library-results__count" aria-live="polite">
        <span class="library-results__count-label">共</span>
        <span class="library-results__total">{{ number_format((int) $total) }}</span>
        <span>{{ $unit }}</span>
        @if ($hasFilters)
            <span class="library-results__filtered"><span class="library-results__red-dot" aria-hidden="true"></span>已筛选</span>
        @endif
    </p>

    @if ($hasFilters)
        <div class="library-results__conditions">
            <span class="library-results__conditions-label">当前条件</span>
            <ul class="library-results__chips" aria-label="当前筛选条件">
                @foreach ($filters as $filter)
                    <li class="library-results__chip">
                        <span class="library-results__chip-text">
                            <span class="library-results__chip-label">{{ $filter['label'] }}：</span>{{ $filter['value'] }}
                        </span>
                        <a href="{{ $filter['url'] }}"
                           class="library-results__remove"
                           aria-label="移除筛选：{{ $filter['label'] }} {{ $filter['value'] }}">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                            </svg>
                        </a>
                    </li>
                @endforeach

                @if ($resetUrl)
                    <li>
                        <a href="{{ $resetUrl }}" class="library-results__reset">清除全部筛选</a>
                    </li>
                @endif
            </ul>
        </div>
    @endif
</div>
