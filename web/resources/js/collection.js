// Fit each row to the actual available width. Widths are known before images decode.
function justify(grid) {
    const cards = [...grid.children];
    const density = document.querySelector('[data-density]');
    const pure = document.querySelector('[data-pure]');
    function setPure(on) {
        grid.classList.toggle('pure', on);
        pure.setAttribute('aria-pressed', String(on));
        pure.title = on ? '显示素材信息' : '纯图片模式';
    }
    try { setPure(localStorage.getItem('vs:pure') === '1'); } catch {}
    pure.addEventListener('click', () => {
        const enabled = !grid.classList.contains('pure');
        setPure(enabled);
        try { localStorage.setItem('vs:pure', enabled ? '1' : '0'); } catch {}
    });
    let compact = false, last = 0;
    try { compact = localStorage.getItem('vs:compact') === '1'; } catch {}

    function layout() {
        const width = grid.getBoundingClientRect().width;
        if (!width || width === last) return;
        last = width;
        grid.classList.toggle('compact', compact);
        grid.classList.add('justified');
        density?.setAttribute('aria-pressed', String(compact));
        const gap = parseFloat(getComputedStyle(grid).columnGap);
        const columns = width < 575 ? 2 : width < 980 ? 3 : Math.max(4, Math.round(width / 345));
        const ideal = width / ((compact ? Math.round(columns * 1.5) : columns) * 1.5);
        let row = [], ratio = 0;
        function finish(final) {
            const available = width - gap * (row.length - 1);
            const height = Math.min(available / ratio, final ? ideal * 1.13 : ideal * 1.65);
            for (const item of row) {
                item.style.width = (Math.floor(height * Number(item.dataset.ratio) * 64) / 64 - .03) + 'px';
                item.style.setProperty('--height', height + 'px');
            }
            row = [];
            ratio = 0;
        }
        for (const card of cards) {
            const next = Number(card.dataset.ratio);
            const target = (width - row.length * gap) / ideal;
            if (row.length && ratio + next / 2 > target) finish(false);
            row.push(card);
            ratio += next;
            if (ratio >= target) finish(false);
        }
        if (row.length) finish(true);
    }
    layout();
    new ResizeObserver(layout).observe(grid);
    density?.addEventListener('click', () => {
        compact = !compact;
        last = 0;
        layout();
        try { localStorage.setItem('vs:compact', compact ? '1' : '0'); } catch {}
    });
    for (const img of grid.querySelectorAll('img')) {
        if (!img.complete) {
            img.classList.add('loading');
            img.addEventListener('load', () => img.classList.remove('loading'), {once:true});
        }
    }
}

export function initCollection() {
    const form = document.querySelector('[data-library-search-form]');
    if (!form) return;
    const grid = document.querySelector('.library-asset-grid');
    if (grid) justify(grid);
    const search = form.querySelector('[name=q]');
    const toggle = form.querySelector('.search-toggle');
    const popups = [...document.querySelectorAll('[data-floating]')];
    function dismiss(except) {
        for (const popup of popups) if (popup !== except) popup.open = false;
    }
    function expand(open) {
        form.closest('.collection-tools').classList.toggle('searching', open);
        toggle.setAttribute('aria-expanded', String(open));
        if (open) {
            dismiss();
            search.focus();
        } else toggle.focus();
    }
    toggle.onclick = () => expand(true);
    form.querySelector('.search-close').onclick = () => expand(false);
    dismiss();
    let viewportWidth = innerWidth;
    window.addEventListener('resize', () => {
        if (viewportWidth !== innerWidth) dismiss();
        viewportWidth = innerWidth;
    });
    for (const popup of popups) {
        popup.addEventListener('toggle', () => {
            if (!popup.open) return;
            dismiss(popup);
            const sheet = popup.querySelector('.filter-sheet');
            sheet.style.removeProperty('--x');
            const bounds = sheet.getBoundingClientRect();
            if (bounds.left < 12) sheet.style.setProperty('--x', (12 - bounds.left) + 'px');
            if (bounds.right > innerWidth - 12) sheet.style.setProperty('--x', (innerWidth - 12 - bounds.right) + 'px');
            if (popup.matches('.photo-meta')) {
                popup.classList.toggle('above', popup.getBoundingClientRect().bottom + bounds.height > innerHeight - 100);
            }
        });
    }
    document.addEventListener('click', e => {
        if (!e.target.closest('[data-floating]')) dismiss();
    });
    document.addEventListener('focusin', e => {
        if (!e.target.closest('[data-floating]')) dismiss();
    });
    document.addEventListener('keydown', e => {
        if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.altKey || e.isComposing) return;
        if (e.key === 'Escape') {
            const open = popups.find(el => el.open);
            if (open) {
                open.open = false;
                open.querySelector('summary').focus();
            } else if (document.querySelector('.searching')) expand(false);
            else if (e.target === search) search.blur();
        }
        if (e.key !== '/' || e.target.closest('input,select,textarea,[contenteditable]')) return;
        e.preventDefault();
        expand(true);
    });
}
