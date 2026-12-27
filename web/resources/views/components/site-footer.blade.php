@props(['latest'=>null])
<footer class="vs-foot">
    <div class="foot-map">
        <div class="foot-identity">
            <a href="{{ route('home') }}" aria-label="VisionSY 首页"><x-wordmark/></a>
            <img src="{{ asset('images/brand/ssyzx-dark.png') }}" alt="湖北省武昌实验中学" width="164" loading="lazy">
        </div>
        <nav aria-label="探索">
            <h2>探索</h2>
            <a href="{{ route('media.index',['view'=>'photos']) }}">全部素材</a>
            <a href="{{ route('media.index',['view'=>'galleries']) }}">活动图库</a>
            @if(request()->routeIs('home') && isset($latest) && $latest->isNotEmpty())
                <a href="#latest">最近入库</a>
            @endif
        </nav>
        <nav aria-label="参与">
            <h2>参与</h2>
            @can('create', App\Models\MediaResource::class)
                <a href="{{ route('media.create') }}">上传作品</a>
            @endcan
            @auth
                <a href="{{ route('dashboard') }}">个人中心</a>
            @else
                <a href="{{ route('login') }}">登录</a>
                <a href="{{ route('register') }}">注册账号</a>
            @endauth
            <button type="button" aria-haspopup="dialog" data-guide-open>使用指南</button>
        </nav>
        <nav aria-label="关于">
            <h2>关于</h2>
            <a href="{{ route('about') }}">关于我们</a>
            <a href="{{ route('about') }}#team">团队成员</a>
            <a href="{{ route('about') }}#contact">联系我们</a>
        </nav>
    </div>
    <div class="foot-base">
        <small>© {{ date('Y') }} VisionSY · 湖北省武昌实验中学</small>
        <a href="#top">回到顶部 ↑</a>
    </div>
</footer>
<x-guide/>
