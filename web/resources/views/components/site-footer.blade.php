<footer class="site-footer">
    <div class="shell site-footer-inner">
        <div class="site-footer-grid">
            <div class="site-footer-brand">
                <a href="{{ route('home') }}" class="site-footer-logo-link">
                    <img src="{{ asset('images/brand/logo.png') }}" class="site-footer-logo" alt="VisionSY">
                    <span class="site-footer-logo-text">
                        <span class="site-footer-name">VisionSY</span>
                        <span class="site-footer-sub">校园影像库</span>
                    </span>
                </a>
                <p class="site-footer-copy">
                    统一归档校园照片、视频与设计素材，按账号权限浏览、检索与取用。
                </p>
            </div>

            <nav class="site-footer-nav" aria-label="页脚导航">
                <a href="{{ route('media.index', ['view' => 'photos']) }}" class="edition-footer-link">全部素材</a>
                <a href="{{ route('media.galleries.index') }}" class="edition-footer-link">图库</a>
                <a href="{{ route('home') }}#guide" class="edition-footer-link">使用指南</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="edition-footer-link">个人中心</a>
                    <a href="{{ route('settings.index') }}" class="edition-footer-link">账号设置</a>
                @else
                    <a href="{{ route('login') }}" class="edition-footer-link">登录</a>
                    <a href="{{ route('register') }}" class="edition-footer-link">注册账号</a>
                @endauth
            </nav>

            <div class="site-footer-school">
                <p class="site-footer-label">学校宣传部 · 校园影像档案</p>
                {{-- 校名原始文件：深色版本用于冷白页脚，比例不改。 --}}
                <img src="{{ asset('images/brand/ssyzx-dark.png') }}"
                     alt="湖北省武昌实验中学 · HuBei Wuchang Experimental High School"
                     class="site-footer-school-mark" loading="lazy">
                <p class="site-footer-school-copy">
                    湖北省武昌实验中学<br>
                    校园影像的归档、检索与分级取用
                </p>
            </div>
        </div>

        <div class="site-footer-bottom">
            <p>© {{ date('Y') }} VisionSY · 学校宣传部</p>
            <p>取景 · 归档 · 取用</p>
        </div>
    </div>
</footer>
