<footer class="border-t border-ink-300 bg-ink-50">
    <div class="shell py-10 sm:py-12">
        <div class="grid gap-10 md:grid-cols-[1.15fr_0.8fr_1fr] md:gap-12 lg:gap-20">
            <div>
                <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-3">
                    <img src="{{ asset('images/brand/logo.png') }}" class="h-10 w-10 object-contain" alt="VisionSY">
                    <span class="flex flex-col leading-none">
                        <span class="text-[15px] font-semibold tracking-tight text-ink-900">VisionSY</span>
                        <span class="mt-1 text-[11px] tracking-[0.08em] text-ink-500">校园媒体资产管理系统</span>
                    </span>
                </a>
                <p class="mt-4 max-w-xs text-sm leading-[1.8] text-ink-600">
                    统一归档校园照片、视频与设计素材，按账号权限浏览、检索与取用。
                </p>
            </div>

            <nav class="grid grid-cols-2 content-start gap-x-7" aria-label="页脚导航">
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

            <div class="md:justify-self-end">
                <p class="font-meta text-[10px] uppercase tracking-[0.18em] text-ink-500">学校 / School</p>
                {{-- 校名原始文件：深色版本用于纸白页脚，比例不改。 --}}
                <img src="{{ asset('images/brand/ssyzx-dark.png') }}"
                     alt="湖北省武昌实验中学 · HuBei Wuchang Experimental High School"
                     class="mt-3 h-8 w-auto opacity-90" loading="lazy">
                <p class="mt-3 text-xs leading-[1.8] text-ink-500">
                    湖北省武昌实验中学<br>
                    学校宣传部 · 校园影像档案
                </p>
            </div>
        </div>

        <div class="mt-10 flex flex-col gap-2 border-t border-ink-200 pt-4 text-[11px] text-ink-500 sm:flex-row sm:items-center sm:justify-between">
            <p>© {{ date('Y') }} VisionSY · 学校宣传部</p>
            <p class="font-meta uppercase tracking-[0.16em]">Campus Image Archive</p>
        </div>
    </div>
</footer>
