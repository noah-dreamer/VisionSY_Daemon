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
    $searchClass = 'library-search '.($showType ? 'library-search--typed' : 'library-search--simple');
@endphp

<form method="GET" action="{{ $action }}" role="search" aria-label="{{ $formLabel }}" {{ $attributes->merge(['class' => $searchClass]) }} data-library-search-form>
    @foreach ($hidden as $name => $value)
        @if ($value !== null && $value !== '')
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endif
    @endforeach

    <div class="library-search__row">
        <div class="library-search__field">
            <label for="{{ $keywordId }}" class="sr-only">{{ $searchLabel }}</label>
            <svg class="library-search__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z"/>
            </svg>
            <input id="{{ $keywordId }}"
                   type="search"
                   name="q"
                   value="{{ $keyword }}"
                   maxlength="200"
                   placeholder="{{ $searchPlaceholder }}"
                   class="form-input library-search__input"
                   data-library-search-input
                   @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>

            <p class="library-search__shortcut" data-search-shortcut-hint hidden>
                <span>按 <kbd class="library-kbd">/</kbd> 聚焦</span>
                <button type="button"
                        class="library-search__shortcut-dismiss"
                        data-search-shortcut-dismiss
                        aria-label="隐藏快捷键提示">
                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                    </svg>
                </button>
            </p>
        </div>

        @if ($showType)
            <div class="library-search__type">
                <label for="{{ $typeId }}" class="sr-only">素材类型</label>
                <select id="{{ $typeId }}" name="type" class="form-input" @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
                    <option value="">全部类型</option>
                    @foreach ($types as $typeOption)
                        <option value="{{ $typeOption->value }}" @selected($type === $typeOption->value)>{{ $typeOption->label() }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <details class="library-search__tags" data-tag-filter @if ($hasSelectedTag) open @endif>
            <summary class="library-search__tags-summary">
                <span class="library-search__tags-title">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581a2.25 2.25 0 0 0 3.182 0l4.318-4.318a2.25 2.25 0 0 0 0-3.182l-9.581-9.581A2.25 2.25 0 0 0 9.568 3Z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z"/>
                    </svg>
                    <span class="library-search__tags-text">按标签筛选</span>
                    <span class="library-search__tags-short">标签</span>
                </span>
                @if ($hasSelectedTag)
                    <span class="library-search__tag-selected">{{ $selectedTag }}</span>
                @endif
                <svg class="library-search__chevron" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                </svg>
            </summary>

            <div class="library-search__tag-field">
                <label for="{{ $tagId }}" class="library-search__field-label">{{ $tagLabel }}</label>
                <input id="{{ $tagId }}"
                       type="search"
                       name="tag"
                       value="{{ $selectedTag }}"
                       maxlength="80"
                       placeholder="{{ $tagPlaceholder }}"
                       class="form-input library-search__input"
                       @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
                <div class="library-search__tag-actions">
                    <p class="library-search__tag-help">输入完整标签后搜索，区分大小写。</p>
                    <button type="submit" class="library-btn library-btn--primary library-btn--sm">应用标签</button>
                </div>
            </div>
        </details>

        <button type="submit" class="library-btn library-btn--primary library-search__submit" aria-label="搜索">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z"/>
            </svg>
            <span class="library-search__submit-label">搜索</span>
        </button>

        @if ($resetUrl && $hasActiveFilters)
            <a href="{{ $resetUrl }}" class="library-search__reset">清除全部筛选</a>
        @endif
    </div>

    @if ($scopeHint)
        <p id="{{ $scopeId }}" class="sr-only">{{ $scopeHint }}</p>
    @endif
</form>

@once
@push('scripts')
<script>
(function () {
    const hint = document.querySelector('[data-search-shortcut-hint]');
    const dismiss = hint ? hint.querySelector('[data-search-shortcut-dismiss]') : null;
    const storageKey = 'visionsy:library-search-hint-hidden';
    let dismissed = false;

    try {
        dismissed = window.sessionStorage.getItem(storageKey) === '1';
    } catch (error) {
        dismissed = false;
    }

    if (hint && !dismissed) {
        hint.hidden = false;
    }

    if (hint && dismiss) {
        dismiss.addEventListener('click', function () {
            hint.hidden = true;

            try {
                window.sessionStorage.setItem(storageKey, '1');
            } catch (error) {
                // 存储不可用时只隐藏当前页面的提示。
            }
        });
    }

    const input = document.querySelector('[data-library-search-form] [data-library-search-input]');

    if (!input) return;

    const isTypingTarget = function (target) {
        return Boolean(target && typeof target.closest === 'function'
            && target.closest('input, textarea, select, [contenteditable], [role="textbox"], [role="combobox"]'));
    };

    const hasOpenOverlay = function () {
        if (document.querySelector('dialog[open]')) return true;

        const menu = document.querySelector('[aria-expanded="true"]');
        if (menu) return true;

        return Array.prototype.some.call(
            document.querySelectorAll('.captcha-modal-overlay, [role="dialog"]'),
            function (element) {
                return !element.hidden
                    && element.getAttribute('aria-hidden') !== 'true'
                    && element.getClientRects().length > 0
                    && window.getComputedStyle(element).visibility !== 'hidden';
            }
        );
    };

    document.addEventListener('keydown', function (event) {
        if (event.defaultPrevented
            || event.metaKey
            || event.ctrlKey
            || event.altKey
            || event.shiftKey
            || event.key !== '/'
            || isTypingTarget(event.target)
            || hasOpenOverlay()) {
            return;
        }

        event.preventDefault();
        input.focus({ preventScroll: true });

        const rect = input.getBoundingClientRect();
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (rect.top < 80 || rect.bottom > window.innerHeight - 40) {
            input.scrollIntoView({
                block: 'center',
                behavior: reduced ? 'auto' : 'smooth',
            });
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape' || document.activeElement !== input) return;
        if (document.querySelector('dialog[open]')) return;

        input.blur();
    });
})();
</script>
@endpush
@endonce
