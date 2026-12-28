@props([
    'title',
    'description' => null,
    'resetUrl' => null,
    'resetLabel' => '清除全部筛选',
    'actionUrl' => null,
    'actionLabel' => null,
    'secondaryUrl' => null,
    'secondaryLabel' => null,
])

<div {{ $attributes->merge(['class' => 'library-empty']) }}>
    <div class="library-empty__icon" aria-hidden="true">
        <svg fill="none" viewBox="0 0 32 32" stroke="currentColor" stroke-width="1.3">
            <rect x="4.75" y="6.75" width="22.5" height="18.5"/>
            <path stroke-linecap="round" d="M4.75 11.25h22.5M9 6.75v4.5M15.75 15.5a3.25 3.25 0 1 1 6.5 0 3.25 3.25 0 0 1-6.5 0Z"/>
            <path stroke-linecap="round" stroke-linejoin="round" d="m8.5 21.5 4.25-4.25 3.25 3.25 3-3 4.5 4.5"/>
        </svg>
    </div>

    <div class="library-empty__text">
        <p class="library-empty__title">{{ $title }}</p>
        @if ($description)
            <p class="library-empty__description">{{ $description }}</p>
        @endif
    </div>

    @if ($resetUrl || $actionUrl || $secondaryUrl)
        <div class="library-empty__actions">
            @if ($resetUrl)
                <a href="{{ $resetUrl }}" class="library-btn library-btn--primary">{{ $resetLabel }}</a>
            @endif

            @if ($actionUrl)
                <a href="{{ $actionUrl }}" class="library-btn {{ $resetUrl ? 'library-btn--outline' : 'library-btn--primary' }}">{{ $actionLabel }}</a>
            @endif

            @if ($secondaryUrl)
                <a href="{{ $secondaryUrl }}" class="library-empty__secondary">{{ $secondaryLabel }}</a>
            @endif
        </div>
    @endif
</div>
