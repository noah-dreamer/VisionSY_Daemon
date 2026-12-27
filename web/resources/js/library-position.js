// Only remember same-tab, same-origin journeys. Never redirect from saved state.
const key = 'vs:browse-origin:2';
const pending = 'vs:browse-return:2';
const canonical = href => {
    const url = new URL(href, location.href);
    if (url.origin !== location.origin) return '';
    const values = new URLSearchParams();
    for (const [name, value] of url.searchParams) if (value) values.set(name, value);
    values.sort();
    return url.pathname + '?' + values;
};
function write(name, data) {
    try { sessionStorage.setItem(name, JSON.stringify({...data, time:Date.now()})); } catch {}
}
function read(name, age) {
    try {
        const item = JSON.parse(sessionStorage.getItem(name));
        if (name === pending) sessionStorage.removeItem(name);
        if (item && Date.now() - item.time < age) return item;
    } catch {}
    return null;
}

function remember(event) {
    if (event.defaultPrevented || event.button || event.metaKey || event.altKey || event.shiftKey || event.ctrlKey) return;
    const link = event.target.closest('a');
    if (!link || link.origin !== location.origin || link.target || link.hasAttribute('download')) return;
    const keyboard = event.detail === 0;
    if (link.hasAttribute('data-featured')) {
        write('vs:featured', {y:scrollY, left:link.parentElement.scrollLeft});
    } else if (link.hasAttribute('data-featured-back')) {
        write(pending, {gallery:link.dataset.featuredBack, url:canonical(link.href), keyboard});
    } else if (link.hasAttribute('data-media-library-back')) {
        const id = location.pathname.match(/\/media\/(\d+)\/?$/)?.[1];
        if (id) write(pending, {id, url:canonical(link.href), keyboard});
    } else if (link.hasAttribute('data-media-library-card-link')) {
        const rail = link.closest('.work-rail');
        const list = new URL(link.href).searchParams.get('return_to');
        write(key, {
            url:canonical(rail ? location.pathname : list || location.href),
            id:link.closest('[data-media-library-card]').dataset.mediaLibraryResourceId,
            role:link.dataset.mediaLibraryCardLink, y:scrollY, left:rail?.scrollLeft || 0,
        });
    }
}

function restore() {
    const intent = read(pending, 30000);
    if (!intent || canonical(location.href) !== intent.url) return;
    const card = intent.gallery
        ? document.querySelector(`[data-featured="${CSS.escape(intent.gallery)}"]`)
        : document.querySelector(`[data-media-library-resource-id="${CSS.escape(intent.id)}"]`);
    if (!card) return;
    const saved = read(intent.gallery ? 'vs:featured' : key, 3600000);
    const sameList = saved && (intent.gallery || saved.url === intent.url);
    const rail = card.closest('.work-rail');
    const target = card.querySelector('[data-media-library-card-link=cover]') || card;
    const image = target.querySelector('img');
    if (image) {
        image.loading = 'eager';
        image.fetchPriority = 'high';
        image.classList.remove('loading');
    }
    // Sizes are established by initCollection before this point. Restore the
    // original viewport, then move only the hidden portion of the target.
    if (sameList) {
        scrollTo({top:saved.y,behavior:'instant'});
        if (rail) rail.scrollLeft = saved.left;
    }
    const rect = target.getBoundingClientRect();
    const top = document.querySelector('.vs-top')?.getBoundingClientRect().bottom + 8 || 0;
    const dock = document.querySelector('.vs-dock');
    const bottom = dock?.offsetHeight ? dock.getBoundingClientRect().top - 8 : innerHeight;
    const delta = rect.top < top ? rect.top - top :
        rect.bottom > bottom ? Math.min(rect.top - top, rect.bottom - bottom) : 0;
    if (Math.abs(delta) > .5) scrollBy({top:delta, behavior:'instant'});
    if (rail && (rect.left < 0 || rect.right > innerWidth)) {
        rail.scrollBy({left:rect.left < 0 ? rect.left : rect.right - innerWidth,behavior:'instant'});
    }
    const title = card.querySelector('[data-media-library-card-link=title]');
    const focus = saved?.role === 'title' && title?.offsetWidth ? title : target;
    if (!intent.keyboard) {
        focus.setAttribute('data-pointer-return', '');
        const clear = () => focus.removeAttribute('data-pointer-return');
        focus.addEventListener('blur', clear, {once:true});
        addEventListener('keydown', clear, {once:true});
    }
    focus.focus({preventScroll:true});
}

export function initLibraryPosition() {
    document.addEventListener('click', remember);
    if (document.querySelector('[data-media-library-card], [data-featured]')) {
        restore();
        addEventListener('pageshow', e => { if (e.persisted) restore(); });
    }
}
