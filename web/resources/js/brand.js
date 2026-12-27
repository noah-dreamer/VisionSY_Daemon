// Place the typographic lockup at the horizon, then bring it to the measured
// navigation slot. All geometry is recalculated on resize, not on each scroll.
export function brandMotion(header, film, reduced) {
    const mark = header.querySelector('.brand-flight');
    if (!mark || !film) return () => {};
    if (navigator.deviceMemory <= 2 || navigator.hardwareConcurrency <= 2) mark.classList.add('flat-reflection');
    const slot = header.querySelector('.nav-word');
    const echo = header.querySelector('.brand-echo');
    let dx, dy, scale, distance, initial;
    const smooth = t => t * t * (3 - 2 * t);

    function measure() {
        const end = slot.getBoundingClientRect();
        const bar = header.getBoundingClientRect();
        const height = film.offsetHeight;
        const phone = matchMedia('(max-width:760px)').matches;
        const width = Math.min(bar.width, height * .89, phone ? innerWidth * .89 : innerWidth * .64);
        const floor = Math.min(height * .735, height - (phone ? 198 : 136));
        const baseline = Math.max(bar.bottom + width * 104 / 544 + 12, floor);
        dx = end.left - bar.left;
        dy = end.bottom - bar.top;
        initial = baseline - bar.top;
        scale = end.width / width;
        distance = Math.max(1, initial - dy);
        mark.style.width = width + 'px';
        update();
    }
    function update() {
        const y = Math.max(0, scrollY);
        const t = Math.min(1, y / distance);
        const p = smooth(t);
        const atRest = t === 1 || (reduced.matches && t > .5);
        header.classList.toggle('arrived', atRest);
        header.classList.toggle('in-flight', !reduced.matches && t > .34);
        if (atRest) return;
        // No timeline and no scroll lock. Reverse scroll retraces exactly.
        const progress = reduced.matches ? 0 : p;
        const x = progress * dx;
        const ratio = 1 - progress * (1 - scale);
        const top = Math.max(dy, initial - y);
        mark.style.transform = 'translate3d(' + x + 'px,' + top + 'px,0) scale(' + ratio + ')';
        echo.style.opacity = Math.max(0, .27 - t * 1.3);
    }
    measure();
    new ResizeObserver(measure).observe(film);
    window.addEventListener('resize', measure);
    reduced.addEventListener('change', measure);
    return update;
}
