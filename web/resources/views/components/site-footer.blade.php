<footer class="vs-foot">
    <span>© {{ date('Y') }} VisionSY · 湖北省武昌实验中学</span>
    <nav aria-label="页脚导航">
        <a href="{{ route('home') }}#guide">使用指南</a>
        @auth
            <form method="POST" action="{{ route('logout') }}">@csrf<button>退出登录</button></form>
        @else
            <a href="{{ route('register') }}">注册账号</a>
        @endauth
    </nav>
</footer>
