<div class="vs-display">
    @php
        $byShot = request('sort') === 'shot';
        $sortParams = array_filter([
            'view' => request()->routeIs('media.index') ? 'photos' : null,
            'sort' => $byShot ? null : 'shot',
            'q' => $keyword,
            'tag' => $selectedTag,
            'type' => $type,
            'status' => $showingArchived ? 'archived' : null,
        ], fn ($value) => $value !== null && $value !== '');
    @endphp
    <a href="{{ url()->query(request()->url(), $sortParams) }}"
       title="切换排序依据">{{ $byShot ? '拍摄时间' : '入库时间' }} ↓</a>
    <button type="button" data-density aria-pressed="false" aria-label="切换紧凑网格">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/></svg>
    </button>
</div>
