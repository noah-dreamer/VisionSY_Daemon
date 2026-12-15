@props([
    'showingArchived' => false,
    'normalUrl',
    'archivedUrl',
    'note' => '',
])

<nav {{ $attributes->merge(['class' => 'library-archive-nav']) }} aria-label="素材状态">
    <a href="{{ $normalUrl }}"
       @if (! $showingArchived) aria-current="page" @endif
       class="{{ $showingArchived ? '' : 'is-active' }}">正常素材</a>
    <span class="library-archive-nav__divider" aria-hidden="true">|</span>
    <a href="{{ $archivedUrl }}"
       @if ($showingArchived) aria-current="page" @endif
       class="{{ $showingArchived ? 'is-active' : '' }}">已归档</a>
    @if ($note !== '')
        <span class="library-archive-nav__note">{{ $note }}</span>
    @endif
</nav>
