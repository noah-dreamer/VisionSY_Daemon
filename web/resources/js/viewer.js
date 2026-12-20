export function initViewer() {
    const type = document.querySelector('.library-search__type');
    if (type) {
        const row = type.parentElement;
        const submit = row.querySelector('[type=submit]');
        const filters = document.querySelector('[data-tag-filter]');
        const mobile = matchMedia('(max-width: 760px)');
        const arrange = () => {
            if (mobile.matches) filters.querySelector('summary').after(type);
            else row.insertBefore(type, submit);
        };
        mobile.addEventListener('change', arrange);
        arrange();
    }

    const density = document.querySelector('[data-density]');
    if (density) {
        function layout(compact) {
            document.querySelector('.library-page').classList.toggle('compact', compact);
            density.setAttribute('aria-pressed', String(compact));
        }
        try { layout(localStorage.getItem('vs:compact') === '1'); } catch {}
        density.onclick = () => {
            const compact = density.getAttribute('aria-pressed') !== 'true';
            layout(compact);
            try { localStorage.setItem('vs:compact', compact ? '1' : '0'); } catch {}
        };
    }

    const frame = document.querySelector('.library-stage__frame');
    if (!frame) return;
    const current = document.querySelector('.vs-strip [aria-current]');
    if (current) {
        const strip = current.parentElement;
        strip.scrollLeft = current.offsetLeft - (strip.clientWidth - current.clientWidth) / 2;
    }
    function step(delta) {
        document.querySelector(`[data-step="${delta}"]`)?.click();
    }
    document.addEventListener('keydown', e => {
        if (e.defaultPrevented || e.repeat || e.metaKey || e.ctrlKey || e.altKey ||
            document.querySelector('dialog[open]') || e.target.closest('input,textarea,select,video,[contenteditable]')) return;
        if (e.key === 'ArrowRight') step(1);
        if (e.key === 'ArrowLeft') step(-1);
        if (e.key === 'Escape') document.querySelector('[data-media-library-back]')?.click();
    });
    let start;
    frame.addEventListener('touchstart', e => {
        start = e.touches.length === 1 ? e.touches[0] : null;
    }, {passive:true});
    frame.addEventListener('touchend', e => {
        if (!start) return;
        const dx = e.changedTouches[0].clientX - start.clientX;
        const dy = e.changedTouches[0].clientY - start.clientY;
        if (Math.abs(dx) > Math.max(55, Math.abs(dy) * 1.6)) step(dx < 0 ? 1 : -1);
        start = null;
    });
}
