/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],
    theme: {
        extend: {
            fontFamily: {
                // 系统中文字体优先，不额外请求外部字库
                sans: [
                    '"PingFang SC"', '"Hiragino Sans GB"', '"Noto Sans CJK SC"',
                    '"Microsoft YaHei"', 'system-ui', 'sans-serif',
                ],
                // 展示级衬线：大标题用宋体系，带一点校刊 / 画册的手感
                display: [
                    '"Songti SC"', '"STSong"', '"Noto Serif SC"',
                    '"Source Han Serif SC"', '"SimSun"', 'serif',
                ],
                // 元数据等宽字：年鉴页码 / 图注式标注
                meta: [
                    'ui-monospace', '"SFMono-Regular"', '"Cascadia Mono"',
                    'Menlo', 'Consolas', 'monospace',
                ],
            },
            colors: {
                // 深青蓝 —— 主操作与品牌色
                brand: {
                    50: '#eff5f4',
                    100: '#d9e8e5',
                    200: '#b6d4d0',
                    300: '#87b7b2',
                    400: '#559690',
                    500: '#2f7674',
                    600: '#155665',
                    700: '#104651',
                    800: '#0d3944',
                    900: '#0c3038',
                    950: '#061f26',
                },
                // 温暖纸白与深墨蓝中性色阶
                ink: {
                    50: '#f7f6f2',
                    100: '#efede7',
                    200: '#e2ded4',
                    300: '#b8b2a5',
                    400: '#8d8e85',
                    500: '#6b6d65',
                    600: '#545c5c',
                    700: '#3e4a4e',
                    800: '#293b44',
                    900: '#172638',
                    950: '#0d1a24',
                },
                // 朱红 —— 只做卷标、小点与极少量强调
                signal: {
                    400: '#d06750',
                    500: '#bc432e',
                    600: '#a33625',
                },
                // 保留 accent 名称以避免既有页面断色，色相收回到品牌青蓝
                accent: {
                    400: '#559690',
                    500: '#2f7674',
                    600: '#155665',
                },
            },
            maxWidth: {
                shell: '80rem',
            },
            borderRadius: {
                '4xl': '2rem',
            },
            boxShadow: {
                soft: '0 1px 2px rgb(23 38 56 / 0.04), 0 8px 24px -18px rgb(23 38 56 / 0.34)',
                card: '0 1px 2px rgb(23 38 56 / 0.05), 0 16px 42px -26px rgb(23 38 56 / 0.38)',
                lift: '0 2px 4px rgb(23 38 56 / 0.06), 0 24px 58px -28px rgb(23 38 56 / 0.42)',
                glow: '0 0 0 1px rgb(21 86 101 / 0.12), 0 12px 34px -18px rgb(21 86 101 / 0.42)',
                'inner-line': 'inset 0 0 0 1px rgb(255 255 255 / 0.08)',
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
                    '50%': { opacity: '0.25' },
                },
                'slow-zoom': {
                    '0%': { transform: 'scale(1)' },
                    '100%': { transform: 'scale(1.06)' },
                },
            },
            animation: {
                'fade-up': 'fade-up 0.6s cubic-bezier(0.22, 1, 0.36, 1) both',
                'fade-in': 'fade-in 0.5s ease both',
                marquee: 'marquee 120s linear infinite',
                'rec-pulse': 'rec-pulse 1.6s ease-in-out infinite',
                'slow-zoom': 'slow-zoom 9s ease-out both',
            },
        },
    },
    plugins: [],
};
