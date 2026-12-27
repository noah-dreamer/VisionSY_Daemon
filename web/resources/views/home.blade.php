@extends('layouts.app')
@section('title', 'VisionSY · 校园影像')
@section('content')
    @if(count($films))
        <svg class="absolute" width="0" height="0" aria-hidden="true">
            <filter id="waterline" color-interpolation-filters="sRGB">
                <feTurbulence type="fractalNoise" baseFrequency=".012 .24" numOctaves="2" result="ripples"/>
                <feDisplacementMap in="SourceGraphic" in2="ripples" scale="18" xChannelSelector="R" yChannelSelector="G"/>
            </filter>
        </svg>
        <section class="cinema" aria-label="作品放映">
            @foreach($films as $film)
                <video muted playsinline preload="{{ $loop->first ? 'auto' : 'none' }}"
                    class="{{ $loop->first ? 'live' : '' }}" aria-hidden="true"
                    @if($loop->first) poster="{{ asset('showcase/'.$film['poster']) }}" @endif
                    data-poster="{{ asset('showcase/'.$film['poster']) }}"
                    data-reflect="{{ !empty($film['reflection']) ? 1 : 0 }}"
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
                        <button type="button" aria-label="上一组图库" data-previous-album hidden><x-symbol name="prev"/></button>
                        <button type="button" aria-label="下一组图库" data-next-album hidden><x-symbol name="next"/></button>
                        <a href="{{ route('media.index', ['view'=>'galleries']) }}">全部图库 <x-symbol name="arrow"/></a>
                    </div>
                </header>
                <div class="home-albums" tabindex="0" aria-label="精选图库，可横向浏览">
                    @foreach($stories as $story)
                        <a class="print" href="{{ route('media.galleries.show', $story) }}">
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
                    <a href="{{ route('media.index',['view'=>'photos']) }}">全部素材 <x-symbol name="arrow"/></a>
                </header>
                <div class="home-latest">
                    @foreach($latest as $item)
                        <a href="{{ route('media.show', $item) }}">
                            <img src="{{ route('media.thumb', $item) }}" loading="lazy" alt="">
                            <strong>{{ trim((string) $item->title) !== '' ? $item->title : $item->original_name }}</strong>
                            <span>{{ $item->created_at?->format('Y.m.d') }}{{ $item->credit ? ' · 摄影 '.$item->credit : ($item->uploader ? ' · 供稿 '.$item->uploader->display_name : '') }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
        <section id="guide" aria-labelledby="guide-heading">
            <div class="closing-row">
                <div>
                    <img src="{{ asset('images/brand/ssyzx-dark.png') }}" alt="湖北省武昌实验中学" loading="lazy">
                    <h2 id="guide-heading">校园影像库</h2>
                </div>
                <div class="closing-actions">
                <button class="guide-open" type="button" aria-haspopup="dialog" data-guide-open>使用指南</button>
                @guest
                    <a class="contribute" href="{{ route('login') }}">登录投稿 <x-symbol name="arrow"/></a>
                @else
                    @can('create', App\Models\MediaResource::class)
                        <a class="contribute" href="{{ route('media.create') }}">上传作品 <x-symbol name="arrow"/></a>
                    @else
                        <a class="contribute" href="{{ route('dashboard') }}">查看我的权限 <x-symbol name="arrow"/></a>
                    @endcan
                @endguest
                @if($latest->isEmpty())
                    <a class="contribute" href="{{ route('media.index',['view'=>'photos']) }}">浏览素材库 <x-symbol name="arrow"/></a>
                @endif
                </div>
            </div>
            <div class="closing-mark" aria-label="VisionSY"><x-wordmark/></div>
            <dialog class="guide-list" aria-labelledby="guide-title">
                <header>
                    <h2 id="guide-title">使用指南</h2>
                    <form method="dialog"><button aria-label="关闭指南"><x-symbol name="close"/></button></form>
                </header>
                <p>VisionSY 是湖北省武昌实验中学的校园影像库。</p>
                <details><summary>如何找到活动照片？</summary><p>在素材库按图库浏览，或搜索活动名称、素材标题、署名和拍摄日期。电脑上可按 / 搜索，用左右方向键切换作品。</p></details>
                <details><summary>如何完成校园网激活？</summary><p>注册后完成邮箱验证，再连接校园网登录。在个人中心可以重新检测网络和查看账号状态。</p></details>
                <details><summary>分级下载有哪些版本？</summary><p>打开作品，点击下载查看当前账号可用的版本。原件和水印版本的权限与每日额度由用户组决定。</p></details>
                <details><summary>怎样投稿和修改信息？</summary><p>请联系学校宣传部或素材库管理员开通投稿权限。开通后，素材库会显示上传入口。上传后可在作品信息中修改标题、标签和署名。只有供稿账号可以修改。</p></details>
            </dialog>
        </section>
    </div>
@endsection
