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
        <svg viewBox="0 0 160 112" fill="none" focusable="false">
            <rect x="8" y="8" width="144" height="96" rx="14" fill="#eaf0ff"/>
            <path d="M34 78 86 26h26L60 78H34Z" fill="#2354eb"/>
            <path d="M72 78 116 34h18L90 78H72Z" fill="#1b46cf" opacity=".72"/>
            <rect x="38" y="32" width="62" height="44" rx="8" fill="#fff" stroke="#2354eb" stroke-width="2.4"/>
            <circle cx="69" cy="54" r="10" stroke="#2354eb" stroke-width="2.4"/>
            <path d="M69 44 75.7 54M79 54 69 60.7M69 64 62.3 54M59 54 69 47.3" stroke="#2354eb" stroke-width="2" stroke-linecap="round"/>
            <circle cx="69" cy="54" r="2.6" fill="#2354eb"/>
            <path d="M22 22v10M22 22h10M138 22h-10M138 22v10M22 90v-10M22 90h10M138 90h-10M138 90v-10" stroke="#10182c" stroke-width="2.6" stroke-linecap="square"/>
            <circle cx="124" cy="54" r="5" fill="#2354eb"/>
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
