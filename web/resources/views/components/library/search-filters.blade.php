@props([
    'action',
    'keyword' => '',
    'selectedTag' => '',
    'type' => '',
    'types' => [],
    'showType' => false,
    'hidden' => [],
    'scopeHint' => '',
    'resetUrl' => null,
    'idPrefix' => 'library-filters',
    'formLabel' => '搜索与筛选',
    'searchLabel' => '搜索关键词',
    'searchPlaceholder' => '搜索标题、描述、标签或文件名…',
    'tagLabel' => '标签（精确匹配）',
    'tagPlaceholder' => '输入完整标签…',
])

@php
    $keyword = (string) $keyword;
    $selectedTag = (string) $selectedTag;
    $type = (string) ($type ?? '');
    $scopeId = $idPrefix.'-scope';
    $keywordId = $idPrefix.'-keyword';
    $tagId = $idPrefix.'-tag';
    $typeId = $idPrefix.'-type';
    $describedBy = $scopeHint !== '' ? $scopeId : null;

    $hasActiveFilters = $keyword !== ''
        || $selectedTag !== ''
        || ($showType && $type !== '');
    $hasSelectedTag = $selectedTag !== '';
@endphp

<form method="GET" action="{{ $action }}" role="search" aria-label="{{ $formLabel }}" class="card p-3 sm:p-5">
    @foreach ($hidden as $name => $value)
        @if ($value !== null && $value !== '')
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endif
    @endforeach

    @if ($formLabel !== '')
        <p class="mb-2 text-xs font-medium text-ink-500">{{ $formLabel }}</p>
    @endif

    <div class="flex flex-wrap items-center gap-2">
        <div class="relative order-1 min-w-0 flex-1">
            <label for="{{ $keywordId }}" class="sr-only">{{ $searchLabel }}</label>
            <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z"/>
            </svg>
            <input id="{{ $keywordId }}"
                   type="search"
                   name="q"
                   value="{{ $keyword }}"
                   maxlength="200"
                   placeholder="{{ $searchPlaceholder }}"
                   class="form-input pl-11"
                   @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
        </div>

        <button type="submit" class="btn-secondary order-2 shrink-0 sm:order-3">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z"/>
            </svg>
            搜索
        </button>

        @if ($showType)
            <div class="order-3 min-w-0 w-full sm:order-2 sm:w-40">
                <label for="{{ $typeId }}" class="sr-only">素材类型</label>
                <select id="{{ $typeId }}" name="type" class="form-input" @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
                    <option value="">全部类型</option>
                    @foreach ($types as $typeOption)
                        <option value="{{ $typeOption->value }}" @selected($type === $typeOption->value)>{{ $typeOption->label() }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        @if ($resetUrl && $hasActiveFilters)
            <a href="{{ $resetUrl }}"
               class="order-4 inline-flex min-h-8 items-center rounded-lg px-2 text-xs font-medium text-ink-500 underline decoration-ink-300 underline-offset-2 transition hover:text-ink-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/60 focus-visible:ring-offset-2">
                清除全部筛选
            </a>
        @endif
    </div>

    <details class="mt-3 min-w-0 rounded-2xl border border-ink-100 bg-ink-50/50 px-3 py-2" data-tag-filter @if ($hasSelectedTag) open @endif>
        <summary class="flex min-h-8 cursor-pointer select-none items-center gap-2 text-sm font-medium text-ink-700 transition hover:text-ink-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/60 focus-visible:ring-offset-2">
            <span>按标签筛选</span>
            @if ($hasSelectedTag)
                <span class="min-w-0 truncate rounded-full bg-brand-50 px-2 py-0.5 text-xs font-normal text-brand-700 ring-1 ring-inset ring-brand-600/20">{{ $selectedTag }}</span>
            @endif
        </summary>

        <div class="mt-2 min-w-0">
            <label for="{{ $tagId }}" class="mb-1 block text-xs font-medium text-ink-700">{{ $tagLabel }}</label>
            <input id="{{ $tagId }}"
                   type="search"
                   name="tag"
                   value="{{ $selectedTag }}"
                   maxlength="80"
                   placeholder="{{ $tagPlaceholder }}"
                   class="form-input"
                   @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
        </div>
    </details>

    @if ($scopeHint)
        <p id="{{ $scopeId }}" class="sr-only">{{ $scopeHint }}</p>
    @endif
</form>
