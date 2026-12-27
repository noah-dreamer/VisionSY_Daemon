import { brandMotion } from './brand';

// Each bar owns one refracting lens. Animate its centre, not the links' layout.
export function initNavigation() {
    const top = document.querySelector('.vs-top');
    if (!top) return;
    const reduce = matchMedia('(prefers-reduced-motion: reduce)');
    const guide = document.querySelector('#guide');
    const film = document.querySelector('.cinema');
    const page = Number(top.dataset.active);
    function section() {
        if (!guide) return page;
        if (guide.getBoundingClientRect().top < innerHeight * .55 ||
            (scrollY > 0 && Math.ceil(scrollY + innerHeight) >= document.documentElement.scrollHeight - 2)) return 2;
        return film && film.getBoundingClientRect().bottom < innerHeight * .45 ? 1 : 0;
    }
    let active = section();
    let origin = active;
    const key = 'vs:nav-transition';
    try {
        const previous = JSON.parse(sessionStorage.getItem(key));
        sessionStorage.removeItem(key);
        if (previous?.url === location.href && Date.now() - previous.time < 4000) origin = previous.from;
    } catch { /* Storage is optional. */ }

    function bar(el, mobile) {
        const tabs = [...el.querySelectorAll('a')];
        const lens = el.querySelector('i');
        let slots = [], gesture, raf, last, lift = 0, velocity = 0;
        let pos = Math.min(origin, tabs.length - 1), target = pos;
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
                const w = gesture ? 48 : 20;
                velocity += ((target - pos) * w * w - 2 * (gesture ? .94 : .73) * w * velocity) * h;
                pos += velocity * h;
                lift += (press - lift) * h * 23;
            }
            if (Math.abs(target - pos) < .0006 && Math.abs(velocity) < .008 && Math.abs(press - lift) < .001) {
                pos = target; lift = press; velocity = raf = 0;
            } else raf = requestAnimationFrame(animate);
            paint();
        }
        function move(i) {
            lens.hidden = i >= tabs.length;
            target = Math.min(i, tabs.length - 1);
            tabs.forEach((a, k) => {
                if (k === i) a.setAttribute('aria-current', 'page');
                else a.removeAttribute('aria-current');
            });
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
            const from = pos;
            if (guide && (i === 0 || i === 2)) {
                event.preventDefault();
                history.replaceState(null, '', i ? '#guide' : location.pathname + location.search);
                select(i);
                (i ? guide : document.body).scrollIntoView({behavior: reduce.matches ? 'instant' : 'smooth'});
                return;
            }
            try { sessionStorage.setItem(key, JSON.stringify({url:a.href, from, time:Date.now()})); } catch {}
            select(i);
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
        return move;
    }
    const movers = [bar(top.querySelector('nav'), false),bar(document.querySelector('.vs-dock'), true)];
    function select(i) { active = i; movers.forEach(move => move(i)); }
    select(active);
    addEventListener('pageshow', e => { if (e.persisted) select(section()); });
    const dock = document.querySelector('.vs-dock');
    const caption = film?.querySelector('.cinema-caption');
    const updateBrand = brandMotion(top, film, reduce);
    const headings = [...document.querySelectorAll('.home-heading,.collection-heading,.collection-tools')];
    let frame = 0;
    function tone() {
        frame = 0;
        const edge = film?.getBoundingClientRect().bottom ?? 0;
        const selected = section();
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
        if (selected !== active) select(selected);
        updateBrand();
    }
    function schedule() { if (!frame) frame = requestAnimationFrame(tone); }
    addEventListener('scroll', schedule, { passive:true });
    addEventListener('resize', schedule);
    addEventListener('pageshow', schedule);
    tone();
}
