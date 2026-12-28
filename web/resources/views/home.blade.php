@extends('layouts.app')
@section('title', 'VisionSY · 校园影像')
@section('content')
    @if(count($films))
        <section class="cinema" aria-label="作品放映">
            @foreach($films as $film)
                <video muted playsinline preload="{{ $loop->first ? 'auto' : 'none' }}"
                    class="{{ $loop->first ? 'live' : '' }}" aria-hidden="true"
                    @if($loop->first) poster="{{ asset('showcase/'.$film['poster']) }}" @endif
                    data-poster="{{ asset('showcase/'.$film['poster']) }}"
                    data-caption="{{ $film['caption'] }}" data-title="{{ $film['title'] }}" src="{{ asset('showcase/'.$film['file']) }}"></video>
            @endforeach
            <div class="cinema-caption">
                <div class="film-title">
                    <h1>{{ $films[0]['title'] }}</h1>
                    <p class="film-caption">{{ $films[0]['caption'] }}</p>
                </div>
                <div class="film-controls">
                    <button data-play aria-label="播放"><x-symbol name="play"/></button>
                    <div class="film-tracks">
                        @foreach($films as $film)
                            <button class="film-track" aria-label="播放 {{ $film['title'] }}"><i></i></button>
                        @endforeach
                    </div>
                    <time data-elapsed>0:00</time>
                    @if(count($films)>1)
                        <button data-prev aria-label="上一部"><x-symbol name="prev"/></button>
                        <button data-next aria-label="下一部"><x-symbol name="next"/></button>
                    @endif
                </div>
                <p role="status" data-play-status></p>
            </div>
            <a class="cinema-browse" href="#stories">浏览影像 <x-symbol name="down"/></a>
        </section>
    @else
        <h1 class="sr-only">VisionSY 校园影像</h1>
    @endif
    <div class="home-page {{ count($films) ? '' : 'without-films' }}" id="stories">
        @if($stories->isNotEmpty())
            <section aria-labelledby="albums">
                <header class="home-heading">
                    <h2 id="albums">图库精选</h2>
                    <div class="album-tools">
                        <button type="button" aria-label="上一组图库" data-rail-prev hidden><x-symbol name="prev"/></button>
                        <button type="button" aria-label="下一组图库" data-rail-next hidden><x-symbol name="next"/></button>
                        <a href="{{ route('media.index', ['view'=>'galleries']) }}">全部图库 <x-symbol name="arrow"/></a>
                    </div>
                </header>
                <div class="home-albums work-rail" tabindex="0" aria-label="精选图库，可横向浏览">
                    @foreach($stories as $story)
                        <a class="print" data-featured="{{ $story->id }}" href="{{ route('media.galleries.show', ['gallery'=>$story, 'origin'=>'featured']) }}">
                            <div class="prints">
                                @foreach(array_slice($story->cover_items, 0, 3) as $frame)
                                    <img src="{{ $frame['thumbnail_url'] }}" loading="lazy" decoding="async" alt="">
                                @endforeach
                            </div>
                            <span>{{ $story->name }}</span>
                            @if($story->event_started_at)<time>{{ $story->event_started_at->format('Y.m.d') }}</time>@endif
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
        @if($latest->isNotEmpty())
            <section aria-labelledby="latest">
                <header class="home-heading">
                    <h2 id="latest">最近入库</h2>
                    <div class="album-tools">
                        <button type="button" aria-label="上一组素材" data-rail-prev hidden><x-symbol name="prev"/></button>
                        <button type="button" aria-label="下一组素材" data-rail-next hidden><x-symbol name="next"/></button>
                        <a href="{{ route('media.index',['view'=>'photos']) }}">全部素材 <x-symbol name="arrow"/></a>
                    </div>
                </header>
                <div class="home-latest work-rail" tabindex="0" aria-label="最近入库，可横向浏览">
                    @foreach($latest as $item)
                        <a data-media-library-card data-media-library-resource-id="{{ $item->id }}"
                           data-media-library-card-link="cover" href="{{ route('media.show', [
                               'resource'=>$item, 'return_to'=>route('media.index', ['view'=>'photos','origin'=>'recent'], false),
                           ]) }}">
                            <img src="{{ route('media.thumb', $item) }}" loading="lazy" alt="">
                            <strong>{{ trim((string) $item->title) !== '' ? $item->title : $item->original_name }}</strong>
                            <span>{{ $item->created_at?->format('Y.m.d') }}{{ $item->credit ? ' · 摄影 '.$item->credit : ($item->uploader ? ' · 供稿 '.$item->uploader->display_name : '') }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
        @if($stories->isEmpty() && $latest->isEmpty())
            <section class="home-empty">
                <h2>校园影像库</h2>
                <a href="{{ route('media.index', ['view'=>'photos']) }}">浏览素材库</a>
            </section>
        @endif
    </div>
@endsection
