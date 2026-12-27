import { brandMotion } from './brand';

// Each bar owns one refracting lens. Animate its centre, not the links' layout.
export function initNavigation() {
    const top = document.querySelector('.vs-top');
    if (!top) return;
    const reduce = matchMedia('(prefers-reduced-motion: reduce)');
    const film = document.querySelector('.cinema');
    // Only the route decides selection. A gesture moves the lens, never aria-current.
    const active = Number(top.dataset.active);
    const key = 'vs:nav-transition';
    function previousPosition() {
        try {
            const saved = JSON.parse(sessionStorage.getItem(key));
            sessionStorage.removeItem(key);
            if (Number.isFinite(saved?.pos) && Date.now() - saved.time < 8000) return saved.pos;
        } catch { /* Session storage is optional. */ }
        return active;
    }
    const origin = previousPosition();
    function bar(el, mobile) {
        const tabs = [...el.querySelectorAll('a')];
        const lens = el.querySelector('i');
        let slots = [], gesture, raf, last, lift = 0, velocity = 0;
        const initial = i => i >= tabs.length ? Math.min(active, tabs.length - 1) : i;
        let pos = initial(origin), target = pos;
        function paint() {
            if (!slots.length) return;
            const x = Math.max(-.06, Math.min(slots.length - .94, pos));
            const left = Math.max(0, Math.min(slots.length - 2, Math.floor(x)));
            const a = slots[left], b = slots[left + 1];
            const mid = a.mid + (b.mid - a.mid) * (x - left);
            const squeeze = Math.min(1, Math.abs(velocity) / 8);
            const width = (a.w + (b.w - a.w) * (x - left)) * (1 + squeeze * .24 + lift * .09);
            lens.style.transform = `translate3d(${mid - width / 2}px,0,0) scale(${width / 80},${1 - squeeze * .08 + lift * .15})`;
            lens.style.setProperty('--glint', (40 - Math.tanh(velocity / 5) * 30) + '%');
        }
        function measure() {
            slots = el.offsetWidth ? tabs.map(a => ({mid: a.offsetLeft + a.offsetWidth / 2, w: a.offsetWidth})) : [];
            paint();
        }
        const observer = new ResizeObserver(measure);
        tabs.forEach(a => observer.observe(a));
        measure();

        function animate(time) {
            let dt = Math.min(.042, (time - last) / 1000);
            last = time;
            const press = gesture ? 1 : 0;
            while (dt > 0) {
                const h = Math.min(.005, dt);
                dt -= h;
                const w = gesture ? 48 : 21;
                velocity += ((target - pos) * w * w - 2 * (gesture ? .98 : .91) * w * velocity) * h;
                pos += velocity * h;
                lift += (press - lift) * h * 23;
            }
            if (Math.abs(target - pos) < .0006 && Math.abs(velocity) < .008 && Math.abs(press - lift) < .001) {
                pos = target; lift = press; velocity = raf = 0;
            } else raf = requestAnimationFrame(animate);
            paint();
        }
        function move(i) {
            lens.hidden = active >= tabs.length;
            target = Math.min(i, tabs.length - 1);
            if ((target - pos) * velocity < 0) velocity = 0;
            if (reduce.matches || !slots.length) {
                cancelAnimationFrame(raf);
                pos = target; velocity = lift = raf = 0;
                paint();
            } else if (!raf) {
                last = performance.now();
                raf = requestAnimationFrame(animate);
            }
        }
        let ignoreClick = false;
        tabs.forEach((a,i) => a.addEventListener('click', event => {
            if (event.detail && ignoreClick) { event.preventDefault(); return; }
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button) return;
            if (i === active && a.pathname === location.pathname && a.search === location.search) {
                event.preventDefault();
                if (location.hash) history.replaceState(history.state, '', a.pathname + a.search);
                window.scrollTo({top:0, behavior:reduce.matches ? 'instant' : 'smooth'});
                move(active);
                return;
            }
            move(i);
        }));
        if (mobile) {
            function place(event) {
                const rect = el.getBoundingClientRect();
                return Math.max(0, Math.min(3, (event.clientX - rect.left - 5) * 4 / (rect.width - 10) - .5));
            }
            el.addEventListener('pointerdown', e => {
                if (!e.isPrimary || e.button !== 0) return;
                ignoreClick = false;
                gesture = {id:e.pointerId, start:e.clientX, moving:false};
                move(active);
            });
            el.addEventListener('pointermove', e => {
                if (gesture?.id !== e.pointerId) return;
                if (!gesture.moving) {
                    if (Math.abs(e.clientX - gesture.start) < 6) return;
                    el.setPointerCapture(e.pointerId);
                    gesture.moving = true;
                }
                move(place(e));
            });
            function finish(e) {
                if (gesture?.id !== e.pointerId) return;
                const drag = gesture.moving;
                gesture = null;
                if (drag && e.type === 'pointerup') {
                    ignoreClick = true;
                    tabs[Math.round(place(e))].click();
                } else move(active);
            }
            for (const name of ['pointerup','pointercancel']) el.addEventListener(name, finish);
            el.addEventListener('lostpointercapture', e => { if (e.target === el) finish(e); });
            el.addEventListener('pointerleave', e => { if (!gesture?.moving) finish(e); });
        }
        function resume(from) {
            cancelAnimationFrame(raf);
            gesture = null;
            velocity = lift = raf = 0;
            ignoreClick = false;
            pos = initial(from);
            measure();
            move(active);
        }
        move(active);
        return { resume, position: () => slots.length ? pos : null };
    }

    const bars = [bar(top.querySelector('nav'), false),bar(document.querySelector('.vs-dock'), true)];
    function remember() {
        const pos = bars[0].position() ?? bars[1].position() ?? active;
        try { sessionStorage.setItem(key, JSON.stringify({pos, time:Date.now()})); } catch {}
    }
    addEventListener('pagehide', remember);
    addEventListener('pageshow', e => {
        if (!e.persisted) return;
        const from = previousPosition();
        bars.forEach(bar => bar.resume(from));
    });
    const dock = document.querySelector('.vs-dock');
    const caption = film?.querySelector('.cinema-caption');
    const updateBrand = brandMotion(top, film, reduce);
    const headings = [...document.querySelectorAll('.home-heading,.collection-heading,.collection-tools')];
    let frame = 0;
    function tone() {
        frame = 0;
        const edge = film?.getBoundingClientRect().bottom ?? 0;
        const space = caption ? caption.getBoundingClientRect().top - top.getBoundingClientRect().bottom : 0;
        const bottom = top.getBoundingClientRect().bottom;
        const headingOffsets = headings.map(el => el.getBoundingClientRect().top - bottom);
        const topEdge = top.offsetTop + top.offsetHeight / 2;
        const dockEdge = dock.getBoundingClientRect().top + dock.offsetHeight / 2;
        if (caption) {
            const opacity = Math.min(1, Math.max(0, (space - 14) / 80));
            film.style.setProperty('--controls', opacity);
            film.classList.toggle('controls-away', opacity === 0);
        }
        // Keep scrolled tools out of the hit area of fixed navigation.
        headings.forEach((el, i) => {
            const gap = headingOffsets[i];
            el.classList.toggle('under-nav', gap <= 0);
            el.style.setProperty('--header-clearance', Math.max(0, Math.min(1, gap / 10)));
        });
        top.classList.toggle('over-film', edge > topEdge);
        top.classList.toggle('scrolled', scrollY > 12);
        dock.classList.toggle('over-film', edge > dockEdge);
        updateBrand();
    }
    function schedule() { if (!frame) frame = requestAnimationFrame(tone); }
    addEventListener('scroll', schedule, { passive:true });
    addEventListener('resize', schedule);
    addEventListener('pageshow', schedule);
    tone();
}
