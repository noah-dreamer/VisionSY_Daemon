import { probeIntranet } from './intranet-probe';
import { initViewerGestures } from './viewer-gestures';

function initStrip(viewer, signal) {
    const strip = viewer.querySelector('.vs-strip');
    if (!strip) return;

    const current = strip.querySelector('[aria-current]');
    const observer = new ResizeObserver(() => {
        strip.scrollLeft = current.offsetLeft - (strip.clientWidth - current.clientWidth) / 2;
    });
    observer.observe(strip);
    current.addEventListener('click', e => e.preventDefault());
    strip.addEventListener('wheel', e => {
        if (e.ctrlKey || Math.abs(e.deltaX) >= Math.abs(e.deltaY)) return;
        e.preventDefault();
        strip.scrollLeft += e.deltaY;
    }, { passive: false });

    let timer;
    function show() {
        clearTimeout(timer);
        viewer.classList.remove('is-idle');
        timer = setTimeout(() => {
            if (strip.matches(':focus-visible, :has(:focus-visible)')) return;
            if (matchMedia('(hover: hover)').matches && strip.matches(':hover')) return;
            viewer.classList.add('is-idle');
        }, 3000);
    }
    for (const event of ['pointermove', 'pointerdown', 'focusin', 'focusout', 'wheel']) {
        viewer.addEventListener(event, show, { passive: true });
    }
    strip.addEventListener('pointerleave', show);
    window.addEventListener('pageshow', show, {signal});
    signal.addEventListener('abort', () => { clearTimeout(timer); observer.disconnect(); });
    show();
}

function initFullscreen(viewer, signal) {
    const button = viewer.querySelector('[data-fullscreen]');
    if (!document.fullscreenEnabled || !viewer.requestFullscreen) return;
    button.hidden = false;
    function update() {
        const active = !!document.fullscreenElement;
        const label = active ? '退出全屏' : '全屏';
        button.setAttribute('aria-pressed', String(active));
        button.setAttribute('aria-label', label);
        button.title = label + ' (F)';
    }
    document.addEventListener('fullscreenchange', update, {signal});
    update();
    button.addEventListener('click', async () => {
        try {
            if (document.fullscreenElement) await document.exitFullscreen();
            else await document.documentElement.requestFullscreen();
        } catch {
            button.title = '浏览器未允许全屏';
        }
    });
}

function initLightbox(viewer, gestures) {
    const dialog = viewer.querySelector('#media-lightbox');
    const trigger = viewer.querySelector('[data-lightbox-open]');
    if (!dialog?.showModal || !trigger) return;

    // Move the existing preview, so opening the dialog never requests another file.
    const image = viewer.querySelector('[data-library-preview-image]');
    const frame = image.parentElement;
    const canvas = dialog.querySelector('[data-lightbox-canvas]');
    trigger.hidden = false;
    trigger.addEventListener('click', () => {
        canvas.append(image);
        dialog.showModal();
        gestures.reset();
    });
    dialog.querySelector('[data-lightbox-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', e => {
        if (e.target === dialog || (e.target === canvas && !gestures.zoomed)) dialog.close();
    });
    dialog.addEventListener('close', () => {
        frame.append(image);
        gestures.reset();
        trigger.focus();
    });
}

function initDownloads(viewer, signal) {
    const menu = viewer.querySelector('.viewer-download');
    document.addEventListener('click', e => {
        if (!menu.contains(e.target) || e.target.closest('a')) menu.open = false;
    }, {signal});
    if (location.hash === '#download') {
        menu.open = true;
        menu.querySelector('summary').focus();
        history.replaceState(history.state, '', location.pathname + location.search);
    }
    const links = menu.querySelectorAll('.intranet-download-link');
    if (!links.length) return;
    probeIntranet().then(isCampus => {
        for (const link of links) {
            const url = new URL(link.href);
            url.searchParams.set('is_campus', isCampus ? '1' : '0');
            link.href = url.href;
        }
    });
}

export function initViewer() {
    const viewer = document.querySelector('.vs-viewer');
    if (!viewer) return;

    const image = viewer.querySelector('.library-stage__frame img');
    if (image && !image.complete) {
        const parent = image.parentElement;
        parent.classList.add('is-loading');
        const done = () => parent.classList.remove('is-loading');
        image.addEventListener('load', done, {once:true});
        image.addEventListener('error', done, {once:true});
    }
    const info = viewer.querySelector('.viewer-info');
    const close = viewer.querySelector('[data-info-close]');
    const downloads = viewer.querySelector('.viewer-download');
    const dialog = viewer.querySelector('#media-lightbox');
    function dismiss(details) {
        details.open = false;
        details.querySelector('summary').focus();
    }
    info.addEventListener('toggle', () => {
        if (info.open) downloads.open = false;
    });
    close.hidden = false;
    close.addEventListener('click', () => dismiss(info));
    const desktop = matchMedia('(min-width: 900px)');
    viewer.addEventListener('click', e => {
        if (!desktop.matches && info.open && !info.contains(e.target)) info.open = false;
    });

    function step(delta) {
        viewer.querySelector(`[data-step="${delta}"]`)?.click();
    }
    const gestures = initViewerGestures(viewer, step);
    const lifecycle = new AbortController();
    const {signal} = lifecycle;
    signal.addEventListener('abort', gestures.destroy);
    initStrip(viewer, signal);
    initFullscreen(viewer, signal);
    initDownloads(viewer, signal);
    initFullscreenSlides(viewer, lifecycle);
    initLightbox(viewer, gestures);

    document.addEventListener('keydown', e => {
        if (e.defaultPrevented || e.repeat || e.metaKey || e.ctrlKey || e.altKey ||
            e.target.closest('input,textarea,select,video,[contenteditable]')) return;
        if (e.key === 'Escape') {
            if (dialog?.open) return; // Native modal dismissal and focus restoration.
            if (downloads.open) dismiss(downloads);
            else if (gestures.zoomed) gestures.reset();
            else if (info.open) dismiss(info);
            else if (!document.fullscreenElement) viewer.querySelector('[data-media-library-back]').click();
        } else if (e.key === '+' || e.key === '=') gestures.zoom(1.4);
        else if (e.key === '-') gestures.zoom(1 / 1.4);
        else if (e.key === '0') gestures.reset();
        else if (e.key === 'ArrowRight') step(1);
        else if (e.key === 'ArrowLeft') step(-1);
        else if (dialog?.open) return;
        else if (e.key.toLowerCase() === 'i') info.querySelector('summary').click();
        else if (e.key.toLowerCase() === 'f') viewer.querySelector('[data-fullscreen]').click();
        else return;
        e.preventDefault();
    }, {signal});
}

// A document navigation exits native fullscreen. Only in that mode, replace the
// authorized viewer fragment and leave all access decisions to the detail route.
function initFullscreenSlides(viewer, lifecycle) {
    let pending;
    viewer.addEventListener('click', async event => {
        const link = event.target.closest('[data-step], [data-delta]');
        if (!document.fullscreenElement || !link || event.defaultPrevented || event.button ||
            event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.origin !== location.origin) return;
        event.preventDefault();
        pending?.abort();
        const controller = pending = new AbortController();
        const {signal} = controller;
        viewer.setAttribute('aria-busy', 'true');
        try {
            const result = await fetch(link.href, {signal, mode:'same-origin', cache:'no-store'});
            if (result.redirected || !result.ok) throw Error('Navigation required');
            const page = new DOMParser().parseFromString(await result.text(), 'text/html');
            const next = page.querySelector('.vs-viewer');
            if (!next) throw Error('Missing viewer');
            const image = next.querySelector('.library-stage__frame img');
            if (image) await Promise.race([image.decode().catch(() => {}), new Promise(r => setTimeout(r, 500))]);
            if (signal.aborted || !viewer.isConnected) return;
            const keepPanel = viewer.querySelector('.viewer-info').open;
            const change = () => {
                if (signal.aborted) return;
                history.replaceState(null, '', link.href);
                document.title = page.title;
                lifecycle.abort();
                viewer.replaceWith(next);
                next.querySelector('.viewer-info').open = keepPanel;
                initViewer();
            };
            if (document.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                const transition = document.startViewTransition(change);
                transition.types?.add(Number(link.dataset.step || link.dataset.delta) > 0 ? 'viewer-next' : 'viewer-previous');
            } else change();
        } catch {
            if (!signal.aborted) location.assign(link.href);
        }
    });
}
