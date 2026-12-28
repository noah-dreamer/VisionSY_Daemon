const clamp = (n, min, max) => Math.min(max, Math.max(min, n));
const distance = (a, b) => Math.hypot(b.x - a.x, b.y - a.y);
const point = e => ({ x: e.clientX, y: e.clientY });

export function initViewerGestures(viewer, step) {
    const frame = viewer.querySelector('.library-stage__frame');
    const image = frame.querySelector('img');
    const surfaces = viewer.querySelectorAll('.library-stage__frame, [data-lightbox-canvas]');
    const pointers = new Map();
    const size = viewer.querySelector('[data-preview-size]');
    let nativeSize = false;
    size?.addEventListener('click', () => {
        nativeSize = !nativeSize;
        reset();
    });
    let scale = 1, x = 0, y = 0;
    let start, lastTap;
    let lastTouch = -Infinity;

    function draw() {
        if (!image) return;
        const surface = image.parentElement;
        if (scale === 1) {
            x = y = 0;
            surface.classList.remove('is-zoomed');
            image.style.transform = '';
            return;
        }
        const maxX = Math.max(0, (image.offsetWidth * scale - surface.clientWidth) / 2);
        const maxY = Math.max(0, (image.offsetHeight * scale - surface.clientHeight) / 2);
        x = clamp(x, -maxX, maxX);
        y = clamp(y, -maxY, maxY);
        surface.classList.add('is-zoomed');
        image.style.transform = `translate(${x}px, ${y}px) scale(${scale})`;
    }

    function fit() {
        if (!image?.naturalWidth) return;
        const surface = image.parentElement;
        // Keep the element's bounds equal to the visible pixels, including portrait frames.
        const width = surface.clientHeight * image.naturalWidth / image.naturalHeight;
        // Percentage sizing follows an interruptible side-panel resize without
        // forcing a layout read after each frame of the transition.
        if (size) {
            const upscale = Math.min(width, surface.clientWidth) > image.naturalWidth + 1;
            size.hidden = !upscale;
            size.textContent = nativeSize ? '适合窗口' : '缩略图 1:1';
            size.title = nativeSize ? '按窗口大小展示' : '按缩略图实际像素查看';
            size.setAttribute('aria-pressed', String(nativeSize));
        }
        const limit = nativeSize ? Math.min(image.naturalWidth, width) : width;
        image.style.width = `min(100%, ${limit}px)`;
        draw();
    }

    function reset() {
        x = y = 0;
        scale = 1;
        start = lastTap = null;
        pointers.clear();
        surfaces.forEach(el => el.classList.remove('is-dragging', 'is-zoomed'));
        fit();
    }

    function zoom(factor, anchor) {
        if (!image?.naturalWidth) return;
        const bounds = image.parentElement.getBoundingClientRect();
        const dx = anchor ? anchor.x - bounds.left - bounds.width / 2 : 0;
        const dy = anchor ? anchor.y - bounds.top - bounds.height / 2 : 0;
        const next = clamp(scale * factor, 1, 6);
        x = dx + (x - dx) * next / scale;
        y = dy + (y - dy) * next / scale;
        scale = next;
        draw();
    }

    function move(e) {
        const before = pointers.get(e.pointerId);
        if (!before) return;
        const after = point(e);
        pointers.set(e.pointerId, after);
        if (pointers.size === 2) {
            const other = [...pointers.values()].find(p => p !== after);
            const factor = distance(other, after) / Math.max(1, distance(other, before));
            zoom(factor, { x: (other.x + after.x) / 2, y: (other.y + after.y) / 2 });
        } else if (scale > 1) {
            x += after.x - before.x;
            y += after.y - before.y;
            draw();
        }
    }

    function end(e) {
        if (!pointers.delete(e.pointerId)) return;
        if (e.pointerType === 'touch') lastTouch = e.timeStamp;
        if (pointers.size) return;
        e.currentTarget.classList.remove('is-dragging');
        if (!start || e.type === 'pointercancel') return;
        const dx = e.clientX - start.x;
        const dy = e.clientY - start.y;
        start = null;

        if (scale === 1 && Math.abs(dx) > Math.max(55, Math.abs(dy) * 1.6)) {
            step(dx < 0 ? 1 : -1);
        } else if (e.pointerType === 'touch' && Math.hypot(dx, dy) < 10) {
            const tap = point(e);
            if (lastTap && e.timeStamp - lastTap.time < 320 && distance(tap, lastTap) < 32) {
                scale > 1 ? reset() : zoom(2, tap);
                lastTap = null;
            } else lastTap = { ...tap, time: e.timeStamp };
        }
    }

    image?.addEventListener('load', fit);
    const observer = new ResizeObserver(fit);
    for (const surface of surfaces) {
        observer.observe(surface);
        surface.addEventListener('pointerdown', e => {
            if (e.button !== 0 || pointers.size >= 2) return;
            e.target.setPointerCapture(e.pointerId);
            pointers.set(e.pointerId, point(e));
            start = pointers.size === 1 ? point(e) : null;
            if (scale > 1 || pointers.size > 1) surface.classList.add('is-dragging');
        });
        surface.addEventListener('pointermove', move);
        surface.addEventListener('pointerup', end);
        surface.addEventListener('pointercancel', end);
        surface.addEventListener('dblclick', e => {
            // A double tap can also synthesize a mouse dblclick without pointerType.
            if (e.timeStamp - lastTouch < 600) return;
            if (scale > 1) reset();
            else zoom(2, point(e));
        });
        surface.addEventListener('wheel', e => {
            if (e.ctrlKey || !image) return;
            e.preventDefault();
            zoom(Math.exp(-e.deltaY * .002), point(e));
        }, { passive: false });
    }
    fit();
    return { reset, zoom, destroy: () => observer.disconnect(), get zoomed() { return scale > 1; } };
}
