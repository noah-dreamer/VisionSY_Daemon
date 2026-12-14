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

<div {{ $attributes->merge(['class' => 'card flex flex-col items-center gap-4 px-6 py-14 text-center']) }}>
    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-ink-100 text-ink-400" aria-hidden="true">
        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z"/>
        </svg>
    </div>

    <div class="max-w-md min-w-0 space-y-1.5">
        <p class="break-words text-base font-semibold text-ink-900 [overflow-wrap:anywhere]">{{ $title }}</p>
        @if ($description)
            <p class="break-words text-sm leading-relaxed text-ink-500 [overflow-wrap:anywhere]">{{ $description }}</p>
        @endif
    </div>

    @if ($resetUrl || $actionUrl || $secondaryUrl)
        <div class="flex flex-wrap items-center justify-center gap-2">
            @if ($resetUrl)
                <a href="{{ $resetUrl }}" class="btn-primary">{{ $resetLabel }}</a>
            @endif

            @if ($actionUrl)
                <a href="{{ $actionUrl }}" class="{{ $resetUrl ? 'btn-secondary' : 'btn-primary' }}">{{ $actionLabel }}</a>
            @endif

            @if ($secondaryUrl)
                <a href="{{ $secondaryUrl }}" class="inline-flex min-h-8 items-center rounded-lg px-2 text-sm font-medium text-ink-500 underline decoration-ink-300 underline-offset-2 transition hover:text-ink-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/60 focus-visible:ring-offset-2">
                    {{ $secondaryLabel }}
                </a>
            @endif
        </div>
    @endif
</div>
