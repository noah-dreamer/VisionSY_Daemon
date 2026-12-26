@props(['name'])
@php
    $paths = [
        'arrow'=>'M4 12h16m-7-7 7 7-7 7',
        'down'=>'M12 4v16m-7-7 7 7 7-7',
        'back'=>'M20 12H4m7-7-7 7 7 7',
        'prev'=>'m15 5-7 7 7 7',
        'next'=>'m9 5 7 7-7 7',
        'pause'=>'M9 5v14M15 5v14',
        'play'=>'M6 4l13 8-13 8Z',
        'plus'=>'M12 5v14M5 12h14',
        'close'=>'M6 6l12 12M6 18 18 6',
        'search'=>'M18 10.5a7.5 7.5 0 1 1-15 0 7.5 7.5 0 1 1 15 0ZM16 16l5 5',
        'tune'=>'M3 7h4m4 0h10M3 17h10m4 0h4M11 7a2 2 0 1 1-4 0 2 2 0 1 1 4 0Zm6 10a2 2 0 1 1-4 0 2 2 0 1 1 4 0Z',
        'grid'=>'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
        'sort'=>'M6 4v16m-3-3 3 3 3-3M11 6h10m-10 6h7m-7 6h4',
        'info'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0ZM12 11v6m0-10v.2',
    ];
@endphp
<svg aria-hidden="true" class="vs-symbol" viewBox="0 0 24 24"><path d="{{ $paths[$name] }}"/></svg>
