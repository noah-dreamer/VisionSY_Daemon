@extends('layouts.app')
@section('title', '校园影像档案 · VisionSY')
@section('content')
    <section class="cinema" aria-label="影像放映室">
        @foreach($films as $film)
            <video muted playsinline preload="{{ $loop->first ? 'auto' : 'none' }}"
                   class="{{ $loop->first ? 'live' : '' }}" aria-hidden="true"
                   @if($loop->first) poster="{{ asset('showcase/'.$film['poster']) }}" @endif
                   data-poster="{{ asset('showcase/'.$film['poster']) }}"
                   data-title="{{ $film['title'] }}" data-subtitle="{{ $film['subtitle'] }}"
                   src="{{ asset('showcase/'.$film['file']) }}"></video>
        @endforeach
        <div class="film-title">
            <p class="film-kicker">影像放映室　 /　 VOL. <span>01</span></p>
            <h1>{{ $films[0]['title'] }}</h1>
            <em>{{ $films[0]['subtitle'] }}</em>
        </div>
        <div class="film-controls">
            <button class="vs-glass" data-play aria-label="播放">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4l13 8-13 8Z"/></svg>
            </button>
            <span>01</span>
            @foreach($films as $film)
                <button class="film-track" aria-label="{{ $film['title'] }}"><i></i></button>
            @endforeach
            <span>{{ sprintf('%02d', count($films)) }}</span>
            <button data-prev class="vs-glass" aria-label="上一部"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
            <button data-next class="vs-glass" aria-label="下一部"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
            <a href="#stories">往下探索 ↓</a>
        </div>
    </section>
    <div id="stories">
        @foreach($stories as $story)
            <section class="photo-story">
                <div data-reveal>
                    <p class="film-kicker">摄影手记　 /　 {{ sprintf('%02d', $loop->iteration) }}</p>
                    <h2>{{ $story->name }}</h2>
                    @if($story->description)<p>{{ Str::limit($story->description, 160) }}</p>@endif
                    <a class="film-link" href="{{ route('media.galleries.show', $story) }}">看这组照片　 →</a>
                </div>
                <a data-reveal data-reveal-delay="130" href="{{ route('media.galleries.show', $story) }}">
                    <img loading="lazy" src="{{ $story->cover_items[0]['thumbnail_url'] }}" alt="{{ $story->name }}">
                </a>
            </section>
        @endforeach
    </div>
    <section id="guide" class="film-about">
        <div data-reveal>
            <p class="film-kicker">关于 VisionSY</p>
            <h2>从你的镜头，<br>看见实验中学。</h2>
            <p>这里收藏着湖北省武昌实验中学的校园影像。<br>如果你也拍下了学校的一刻，欢迎投稿。</p>
            @guest
                <a class="film-link" href="{{ route('login') }}">登录投稿　 →</a>
            @else
                @can('create', App\Models\MediaResource::class)
                    <a class="film-link" href="{{ route('media.create') }}">上传作品　 →</a>
                @else
                    <a class="film-link" href="{{ route('dashboard') }}">查看我的权限　 →</a>
                @endcan
            @endguest
            <details>
                <summary>校园网激活与分级下载</summary>
                <p>注册后验证邮箱，在校园网内完成激活。高清预览、水印版本及原文件的取用范围由账号权限决定。</p>
            </details>
        </div>
    </section>
@endsection
