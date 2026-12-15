@props([
    'tone' => 'blue',
])

<span {{ $attributes->merge(['class' => 'library-mark library-mark--'.$tone]) }} aria-hidden="true">
    <svg viewBox="0 0 40 40" fill="none" focusable="false">
        <path d="M2.5 12V2.5H12M28 2.5h9.5V12M37.5 28v9.5H28M12 37.5H2.5V28"
              stroke="currentColor" stroke-width="2.6" stroke-linecap="square"/>
        <circle cx="20" cy="20" r="9.25" stroke="currentColor" stroke-width="1.9"/>
        <path d="M20 10.75 26.4 20M29.25 20 20 26.4M20 29.25 13.6 20M10.75 20 20 13.6"
              stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
        <circle cx="20" cy="20" r="2.3" fill="currentColor"/>
    </svg>
</span>
