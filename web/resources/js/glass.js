export function initGlass() {
    if (typeof CSS === 'undefined' || typeof CSS.supports !== 'function') return;
    if (!CSS.supports('backdrop-filter', 'blur(1px)') &&
        !CSS.supports('-webkit-backdrop-filter', 'blur(1px)')) return;
    if (!/Chrom(e|ium)\//.test(navigator.userAgent) || navigator.deviceMemory <= 2 ||
        matchMedia('(prefers-reduced-transparency: reduce), (forced-colors: active)').matches) return;
    const probe = document.createElement('div');
    probe.style.backdropFilter = 'url(#liquid-lens-probe)';
    probe.style.webkitBackdropFilter = 'url(#liquid-lens-probe)';
    if (!/url\(/.test(probe.style.backdropFilter) && !/url\(/.test(probe.style.webkitBackdropFilter)) return;

    const mount = (selector, id, BEZEL, MAX_SHIFT, aspect = 1) => {
        const feImage = document.getElementById(id + '-map');
        // 色散：RGB 三通道位移器，强度依次递减（红光折射最弱→红边在外，模拟真实玻璃色散）
        const feMaps = [
            [document.getElementById(id + '-dr'), 1.00],
            [document.getElementById(id + '-dg'), 0.93],
            [document.getElementById(id + '-db'), 0.86],
        ];
        const bar = document.querySelector(selector);
        if (!feImage || feMaps.some(([el]) => !el) || !bar) return;

        const smoothStep = (a, b, t) => {
            t = Math.min(Math.max((t - a) / (b - a), 0), 1);
            return t * t * (3 - 2 * t);
        };
        // 圆角矩形有向距离场：内部为负、边缘为 0、外部为正
        const sdf = (x, y, hw, hh, r) => {
            const qx = (Math.abs(x) - hw) / aspect + r;
            const qy = Math.abs(y) - hh + r;
            return Math.min(Math.max(qx, qy), 0) + Math.hypot(Math.max(qx, 0), Math.max(qy, 0)) - r;
        };

        const buildMap = (w, h, radius) => {
            const canvas = document.createElement('canvas');
            canvas.width = w;
            canvas.height = h;
            const ctx = canvas.getContext('2d');
            const img = ctx.createImageData(w, h);
            const data = img.data;
            const hw = w / 2, hh = h / 2;
            const r = Math.min(radius, hw, hh);
            for (let py = 0; py < h; py++) {
                for (let px = 0; px < w; px++) {
                    const x = px + 0.5 - hw;
                    const y = py + 0.5 - hh;
                    // The straight middle of a long bar repeats one column.
                    if (Math.abs(x) < hw - (r + 2) * aspect && px > 0) {
                        const i = (py * w + px) * 4;
                        data[i] = data[i-4];
                        data[i+1] = data[i-3];
                        data[i+2] = 128;
                        data[i+3] = 255;
                        continue;
                    }
                    const d = sdf(x, y, hw, hh, r);
                    // 数值梯度 ≈ 边缘外法线方向
                    const gx = sdf(x + 1, y, hw, hh, r) - sdf(x - 1, y, hw, hh, r);
                    const gy = sdf(x, y + 1, hw, hh, r) - sdf(x, y - 1, hw, hh, r);
                    const glen = Math.hypot(gx, gy) || 1;
                    // 距边缘 BEZEL 以内平滑升到 1，二次衰减保证中心大面积完全无畸变
                    const t = smoothStep(-BEZEL, -0.5, d);
                    const shift = t * t * MAX_SHIFT;
                    // 沿法线向内采样 → 中心内容被"放大"挤到边缘，即凸透镜观感
                    const dx = -(gx / glen) * shift;
                    const dy = -(gy / glen) * shift;
                    const i = (py * w + px) * 4;
                    data[i]     = Math.round((dx / (MAX_SHIFT * 2) + 0.5) * 255);
                    data[i + 1] = Math.round((dy / (MAX_SHIFT * 2) + 0.5) * 255);
                    data[i + 2] = 128;
                    data[i + 3] = 255;
                }
            }
            ctx.putImageData(img, 0, 0);
            return canvas.toDataURL();
        };

        let raf = 0, size;
        const refresh = () => {
            const rect = { width: bar.offsetWidth, height: bar.offsetHeight };
            const w = Math.max(2, Math.round(rect.width));
            const h = Math.max(2, Math.round(rect.height));
            const radius = parseFloat(getComputedStyle(bar).borderTopLeftRadius) || 24;
            if (!bar.offsetWidth || size === w + 'x' + h) return;
            size = w + 'x' + h;
            const map = buildMap(w, h, radius);
            feImage.setAttribute('href', map);
            feImage.setAttribute('x', '0');
            feImage.setAttribute('y', '0');
            feImage.setAttribute('width', String(w));
            feImage.setAttribute('height', String(h));
            feMaps.forEach(([el, k]) => el.setAttribute('scale', String(MAX_SHIFT * 2 * k)));
            document.documentElement.classList.add('supports-refraction');
        };
        refresh();
        new ResizeObserver(() => {
            cancelAnimationFrame(raf);
            raf = requestAnimationFrame(refresh);
        }).observe(bar);
    };

    if (document.querySelector('.vs-viewer')) {
        mount('.viewer-bar', 'top-lens', 9, 10);
        mount('.vs-strip', 'dock-lens', 9, 10);
        return;
    }
    mount('.vs-tabs', 'top-lens', 10, 14);
    mount('.vs-account', 'account-lens', 10, 13);
    mount('.vs-dock', 'dock-lens', 14, 22);
    mount('.vs-tabs .vs-drop', 'tab-lens', 7, 8);
    mount('.vs-dock .vs-drop', 'drop-lens', 9, 10);
}
