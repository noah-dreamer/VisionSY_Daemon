@props(['items'])
@if($items->hasPages())
<nav class="page-controls" role="navigation" aria-label="分页">
    @if($items->previousPageUrl())
        <a rel="prev" href="{{ $items->previousPageUrl() }}"><x-symbol name="prev"/> 上一页</a>
    @else
        <span aria-disabled="true"><x-symbol name="prev"/> 上一页</span>
    @endif
    <div aria-label="选择页码">
        @php
            $page = $items->currentPage();
            $last = $items->lastPage();
            $pages = array_unique([1, ...range(max(1, $page - 2), min($page + 2, $last)), $last]);
            $previous = 0;
        @endphp
        @foreach ($pages as $number)
            @if($number > $previous + 1)<span aria-hidden="true">…</span>@endif
            <a href="{{ $items->url($number) }}" aria-label="第 {{ $number }} 页"
               @if($number === $page) aria-current="page" @endif>{{ $number }}</a>
            @php $previous = $number; @endphp
        @endforeach
    </div>
    <span class="page-total">第 {{ $page }} 页，共 {{ $last }} 页</span>
    @if($items->hasMorePages())
        <a rel="next" href="{{ $items->nextPageUrl() }}">下一页 <x-symbol name="next"/></a>
    @else
        <span aria-disabled="true">下一页 <x-symbol name="next"/></span>
    @endif
</nav>
@endif
