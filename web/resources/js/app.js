import Alpine from 'alpinejs';
import {
    initAutoSubmitFilters,
    initEnhancedSelects,
} from './enhanced-select';
import { initLibraryPosition } from './library-position';
import { enhanceTagInputs } from './tag-input';

import { initGlass } from './glass';
import { initNavigation } from './navigation';
import { initCinema } from './cinema';
import { initViewer } from './viewer';

document.documentElement.classList.add('js');
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = window.matchMedia('(pointer: fine)').matches;

function initReveal() {
    const items = document.querySelectorAll('[data-reveal]');
    if (!items.length) return;

    if (reduceMotion || !('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-revealed'));
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-revealed');
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });

    items.forEach((el) => {
        // data-reveal-delay="120" -> 延迟 120ms；
        // 容器可用 data-reveal-stagger 给子元素自动级联。
        const delay = el.dataset.revealDelay;
        if (delay) el.style.setProperty('--reveal-delay', `${delay}ms`);
        observer.observe(el);
    });

    document.querySelectorAll('[data-reveal-stagger]').forEach((group) => {
        const step = Number(group.dataset.revealStagger) || 90;
        group.querySelectorAll(':scope [data-reveal]').forEach((el, i) => {
            if (!el.dataset.revealDelay) {
                el.style.setProperty('--reveal-delay', `${i * step}ms`);
            }
        });
    });
}

/* ---------------- 顶部阅读进度条 ---------------- */
function initScrollProgress() {
    const bar = document.getElementById('scroll-progress');
    if (!bar) return;
    let ticking = false;
    const update = () => {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        const p = max > 0 ? Math.min(window.scrollY / max, 1) : 0;
        bar.style.setProperty('--scroll-progress', p.toFixed(4));
        ticking = false;
    };
    window.addEventListener('scroll', () => {
        if (!ticking) { requestAnimationFrame(update); ticking = true; }
    }, { passive: true });
    update();
}

/* ---------------- 指针效果 ---------------- */
function initPointerFX() {
    if (reduceMotion || !finePointer) return;

    /* 1) 指针视差：容器 [data-parallax-scene]，子层 [data-parallax="深度"]。
          指针离中心越远，各层按深度轻微位移，形成取景器般的纵深。 */
    document.querySelectorAll('[data-parallax-scene]').forEach((scene) => {
        const layers = scene.querySelectorAll('[data-parallax]');
        if (!layers.length) return;
        let raf = null;
        let tx = 0, ty = 0;
        const render = () => {
            layers.forEach((layer) => {
                const depth = parseFloat(layer.dataset.parallax) || 8;
                layer.style.transform = `translate3d(${tx * depth}px, ${ty * depth}px, 0)`;
            });
            raf = null;
        };
        scene.addEventListener('pointermove', (e) => {
            const r = scene.getBoundingClientRect();
            tx = ((e.clientX - r.left) / r.width - 0.5);
            ty = ((e.clientY - r.top) / r.height - 0.5);
            if (!raf) raf = requestAnimationFrame(render);
        });
        scene.addEventListener('pointerleave', () => {
            tx = 0; ty = 0;
            if (!raf) raf = requestAnimationFrame(render);
        });
    });

    /* 2) 聚光卡片 / 液态玻璃流光：写入指针坐标 --sx / --sy
          导航栏（.liquid-glass-dark）已按 Apple 材质移除指针流光 ::after（Apple 玻璃无光标跟随高光），
          选择器不再包含它。 */
    document.addEventListener('pointermove', (e) => {
        const card = e.target.closest?.('.card-spot, .liquid-glass, .liquid-glass-light');
        if (!card) return;
        const r = card.getBoundingClientRect();
        card.style.setProperty('--sx', `${((e.clientX - r.left) / r.width) * 100}%`);
        card.style.setProperty('--sy', `${((e.clientY - r.top) / r.height) * 100}%`);
    }, { passive: true });

    /* 3) 深色面跟随光斑：.glow-scene 内更新 --gx / --gy */
    document.querySelectorAll('.glow-scene').forEach((scene) => {
        scene.addEventListener('pointermove', (e) => {
            const r = scene.getBoundingClientRect();
            scene.style.setProperty('--gx', `${((e.clientX - r.left) / r.width) * 100}%`);
            scene.style.setProperty('--gy', `${((e.clientY - r.top) / r.height) * 100}%`);
            scene.classList.add('is-glowing');
        }, { passive: true });
        scene.addEventListener('pointerleave', () => scene.classList.remove('is-glowing'));
    });

    /* 4) 磁性按钮：[data-magnetic] 在指针接近时轻微吸附 */
    document.querySelectorAll('[data-magnetic]').forEach((el) => {
        const strength = parseFloat(el.dataset.magnetic) || 0.22;
        el.style.transition = 'transform 0.25s cubic-bezier(0.22, 1, 0.36, 1)';
        el.addEventListener('pointermove', (e) => {
            const r = el.getBoundingClientRect();
            const dx = e.clientX - (r.left + r.width / 2);
            const dy = e.clientY - (r.top + r.height / 2);
            el.style.transform = `translate(${dx * strength}px, ${dy * strength}px)`;
        });
        el.addEventListener('pointerleave', () => {
            el.style.transform = '';
        });
    });
}

/* ---------------- 导航栏背景感知自适应亮暗（任务2）----------------
   按"导航栏正下方那一小条像素"背后 section 的深浅，给 <header> 打 nav-tone-{dark|light}，
   CSS 据此切换 .nav-bar.liquid-glass-dark 的玻璃配色与文字颜色（见 app.css）。
   用 elementFromPoint 点采样 + rAF 节流 scroll，比 IntersectionObserver 的整体可见性判断
   更贴合"导航栏此刻背后是谁"的语义。section 通过 data-nav-tone 属性声明深浅。
   无标注页面（如 dashboard/admin）默认按深色处理，维持原深色玻璃观感，
   并由 .liquid-glass-dark 兜底对比度保证可读。 */
document.addEventListener('DOMContentLoaded', () => {
    initReveal();
    initScrollProgress();
    initPointerFX();
    initGlass();
    initNavigation();
    initCinema();
    initViewer();
    initEnhancedSelects();
    enhanceTagInputs();
    initAutoSubmitFilters();
    initLibraryPosition();
});


/* 邮箱验证码输入页：重发冷却倒计时 */
Alpine.data('verifyCodeInput', (initialCooldown = 0) => ({
    code: '',
    cooldown: initialCooldown,
    init() {
        if (this.cooldown > 0) this._tick();
    },
    _tick() {
        const timer = setInterval(() => {
            this.cooldown--;
            if (this.cooldown <= 0) { this.cooldown = 0; clearInterval(timer); }
        }, 1000);
    },
}));

/* 媒体库上传页：拖拽选择文件 */
Alpine.data('mediaUpload', () => ({
    dragging: false,
    submitting: false,
    fileName: '',
    fileSize: '',
    setFile(files) {
        if (!files || !files.length) return;
        const file = files[0];
        // 拖拽路径下同步到 <input type=file>
        if (this.$refs.input && this.$refs.input.files !== files) {
            const dt = new DataTransfer();
            dt.items.add(file);
            this.$refs.input.files = dt.files;
        }
        this.fileName = file.name;
        const units = ['B', 'KB', 'MB', 'GB'];
        let size = file.size, u = 0;
        while (size >= 1024 && u < units.length - 1) { size /= 1024; u++; }
        this.fileSize = `${size.toFixed(u === 0 ? 0 : 1)} ${units[u]}`;
    },
}));

window.Alpine = Alpine;
Alpine.start();
