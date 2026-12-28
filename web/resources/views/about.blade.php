@extends('layouts.app')
@section('title', '关于我们 · VisionSY')
@section('content')
@php
    $studio = config('studio');
@endphp
<div class="studio">
    <header class="studio-head">
        <h1>{{ $studio['title'] }}</h1>
        <div>
            <p>{{ $studio['intro'] }}</p>
            @if($studio['demo'])
                <small>团队介绍演示版 · 成员与历程为示例</small>
            @endif
        </div>
    </header>
    <div class="studio-cover">
        <svg aria-hidden="true" width="0" height="0" class="absolute">
            <filter id="campus-alpha"><feComponentTransfer><feFuncA type="linear" slope="4.9"/></feComponentTransfer></filter>
        </svg>
        <img src="{{ asset($studio['cover']) }}" alt="湖北省武昌实验中学校园" fetchpriority="high">
    </div>
    <nav aria-label="关于我们目录" class="studio-index">
        @foreach($studio['chapters'] as $id => $heading)
            <a href="#{{ $id }}">{{ $heading }}</a>
        @endforeach
    </nav>
    @foreach($studio['chapters'] as $id => $heading)
        <section id="{{ $id }}" class="studio-chapter" aria-labelledby="title-{{ $id }}">
            <h2 id="title-{{ $id }}"><span>{{ sprintf('%02d', $loop->iteration) }}</span>{{ $heading }}</h2>
            @switch($id)
                @case('origin')
                    <div class="studio-copy">
                        @foreach($studio['origin'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
                    </div>
                    @break
                @case('team')
                    <p class="studio-note">{{ $studio['demo'] ? '示例分工，以工作物件代替成员肖像。' : '认识参与拍摄、整理与开发的同学。' }}</p>
                    <div class="studio-people">
                        @foreach($studio['members'] as $person)
                            <article>
                                <img src="{{ asset($person['photo']) }}" loading="lazy" alt="{{ $person['alt'] }}">
                                <h3>{{ $person['name'] }} <span>{{ $person['role'] }}</span></h3>
                                <p>{{ $person['bio'] }}</p>
                            </article>
                        @endforeach
                    </div>
                    @break
                @case('history')
                    <div>
                        @if($studio['demo'])<p class="studio-note">以下为示例年表，未对应真实校史。</p>@endif
                        @foreach($studio['milestones'] as $entry)
                            <details class="studio-event" @if($loop->first) open @endif>
                                <summary><span>{{ $entry['date'] }}</span>{{ $entry['title'] }}</summary>
                                <p>{{ $entry['text'] }}</p>
                            </details>
                        @endforeach
                    </div>
                    @break
                @case('thanks')
                    <ul>@foreach($studio['thanks'] as $line)<li>{{ $line }}</li>@endforeach</ul>
                    @break
                @case('contact')
                    <div class="studio-copy">
                        <p>{{ $studio['contact'] }}</p>
                        @if($studio['email'])<a href="mailto:{{ $studio['email'] }}">{{ $studio['email'] }}</a>@endif
                        @can('create', App\Models\MediaResource::class)
                            <a href="{{ route('media.create') }}">上传作品 <x-symbol name="arrow"/></a>
                        @else
                            <a href="{{ route(auth()->check() ? 'dashboard' : 'login') }}">{{ auth()->check() ? '查看投稿权限' : '登录查看投稿权限' }} <x-symbol name="arrow"/></a>
                        @endcan
                    </div>
                    @break
            @endswitch
        </section>
    @endforeach
</div>
@endsection
