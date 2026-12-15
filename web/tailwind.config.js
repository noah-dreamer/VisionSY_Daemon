/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],
    theme: {
        extend: {
            fontFamily: {
                // 现代系统无衬线中文，不请求外部字库
                sans: [
                    '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"',
                    '"PingFang SC"', '"Hiragino Sans GB"', '"Noto Sans CJK SC"',
                    '"Microsoft YaHei"', 'system-ui', 'sans-serif',
                ],
                // 展示标题沿用无衬线，靠字重与字距建立层级
                display: [
                    '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"',
                    '"PingFang SC"', '"Hiragino Sans GB"', '"Noto Sans CJK SC"',
                    '"Microsoft YaHei"', 'system-ui', 'sans-serif',
                ],
                // 数据与标签同样使用系统无衬线，数字等宽
                meta: [
                    '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"',
                    '"PingFang SC"', '"Hiragino Sans GB"', '"Noto Sans CJK SC"',
                    '"Microsoft YaHei"', 'system-ui', 'sans-serif',
                ],
            },
            colors: {
                // 电光钴蓝 —— 主操作与品牌色
                brand: {
                    50: '#eef3ff',
                    100: '#dce6ff',
                    200: '#bfd0ff',
                    300: '#93adff',
                    400: '#5c80ff',
                    500: '#3a65f5',
                    600: '#2354eb',
                    700: '#1a43c9',
                    800: '#19379f',
                    900: '#192f7a',
                    950: '#101d4a',
                },
                // 冷白画布、墨黑蓝主字、石板灰次字
                ink: {
                    50: '#f5f7fc',
                    100: '#e9edf6',
                    200: '#dbe2f0',
                    300: '#c3ccdf',
                    400: '#96a2b9',
                    500: '#6f7d95',
                    600: '#53617a',
                    700: '#3a4862',
                    800: '#253354',
                    900: '#10182c',
                    950: '#0a1020',
                },
                // 荧光青柠 —— 仅用于深色面上的极少量高光
                signal: {
                    400: '#e3ff93',
                    500: '#d5fc64',
                    600: '#b9e83f',
                },
                // 保留 accent 名称，色相收回到品牌钴蓝
                accent: {
                    400: '#5c80ff',
                    500: '#3a65f5',
                    600: '#2354eb',
                },
            },
            maxWidth: {
                shell: '80rem',
            },
            borderRadius: {
                '4xl': '2rem',
            },
            boxShadow: {
                soft: '0 1px 2px rgb(16 24 44 / 0.04), 0 8px 24px -18px rgb(16 24 44 / 0.20)',
                card: '0 1px 2px rgb(16 24 44 / 0.04), 0 18px 44px -28px rgb(16 24 44 / 0.24)',
                lift: '0 2px 6px rgb(16 24 44 / 0.06), 0 28px 64px -32px rgb(16 24 44 / 0.28)',
                glow: '0 0 0 1px rgb(35 84 235 / 0.14), 0 14px 34px -20px rgb(35 84 235 / 0.36)',
                'inner-line': 'inset 0 0 0 1px rgb(255 255 255 / 0.10)',
            },
            keyframes: {
                'fade-up': {
                    '0%': { opacity: '0', transform: 'translateY(12px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                'fade-in': {
                    '0%': { opacity: '0' },
                    '100%': { opacity: '1' },
                },
                marquee: {
                    '0%': { transform: 'translateX(0)' },
                    '100%': { transform: 'translateX(-50%)' },
                },
                'rec-pulse': {
                    '0%, 100%': { opacity: '1' },
                    '50%': { opacity: '1' },
                },
                'slow-zoom': {
                    '0%': { transform: 'scale(1)' },
                    '100%': { transform: 'scale(1.06)' },
                },
            },
            animation: {
                'fade-up': 'fade-up 0.55s cubic-bezier(0.2, 0.8, 0.2, 1) both',
                'fade-in': 'fade-in 0.45s cubic-bezier(0.2, 0.8, 0.2, 1) both',
                marquee: 'marquee 120s linear infinite',
                'rec-pulse': 'rec-pulse 1.6s ease-in-out infinite',
                'slow-zoom': 'slow-zoom 9s ease-out both',
            },
        },
    },
    plugins: [],
};
