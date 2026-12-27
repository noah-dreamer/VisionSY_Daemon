import { probeIntranet } from './intranet-probe';
import { initViewerGestures } from './viewer-gestures';

function initStrip(viewer, signal) {
    const strip = viewer.querySelector('.vs-strip');
    if (!strip) return;

    const current = strip.querySelector('[aria-current]');
    const center = () => {
        const offset = current.getBoundingClientRect().left - strip.getBoundingClientRect().left;
        strip.scrollLeft += offset - (strip.clientWidth - current.clientWidth) / 2 - strip.clientLeft;
    };
    const observer = new ResizeObserver(center);
    observer.observe(strip);
    signal.addEventListener('abort', () => observer.disconnect());
    center();
    current.addEventListener('click', e => e.preventDefault());
    strip.addEventListener('wheel', e => {
        if (e.ctrlKey || Math.abs(e.deltaX) >= Math.abs(e.deltaY)) return;
        e.preventDefault();
        strip.scrollLeft += e.deltaY;
    }, { passive: false });
}

// The first tap on an idle viewer always lands on the stage, even directly over
// a hidden action. Keep native disclosures and keyboard focus fully visible.
function initControls(viewer, signal) {
    const controls = '.viewer-bar, .vs-strip, .vs-step, .viewer-head a, .viewer-message';
    const hover = matchMedia('(hover: hover)');
    let timer;
    function show() {
        clearTimeout(timer);
        viewer.classList.remove('is-idle');
        timer = setTimeout(() => {
            if (viewer.querySelector('.viewer-info[open], .viewer-download[open], dialog[open], :focus-visible')) return;
            if (hover.matches && viewer.querySelector(`:is(${controls}):hover`)) return;
            viewer.classList.add('is-idle');
        }, 3000);
    }
    for (const event of ['pointermove', 'pointerdown', 'focusin', 'focusout', 'wheel', 'pointerleave']) {
        viewer.addEventListener(event, show, {passive: true});
    }
    viewer.addEventListener('toggle', show, true);
    document.addEventListener('keydown', show, {signal});
    window.addEventListener('pageshow', show, {signal});
    signal.addEventListener('abort', () => clearTimeout(timer));
    show();
}

// Sample only the image already authorized and loaded by the detail page.
// Limit the cast to a few RGB levels around charcoal, even for vivid photos.
function sampleAmbient(viewer, image) {
    if (navigator.deviceMemory <= 2 || matchMedia('(forced-colors: active)').matches) return;
    try {
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = 8;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(image, 0, 0, 8, 8);
        const pixels = ctx.getImageData(0, 0, 8, 8).data;
        const rgb = [0, 0, 0];
        for (let i = 0; i < pixels.length; i += 4) {
            for (let channel = 0; channel < 3; channel++) rgb[channel] += pixels[i + channel] / 64;
        }
        const mean = (rgb[0] + rgb[1] + rgb[2]) / 3;
        const tone = rgb.map(c => Math.round(18 + mean * .04 + Math.max(-5, Math.min(5, (c - mean) * .08))));
        viewer.style.setProperty('--ambient', `rgb(${tone.join(' ')})`);
    } catch {
        // A disabled canvas or cross-origin derivative leaves the default neutral background.
    }
}

function initImage(viewer) {
    const frame = viewer.querySelector('.library-stage__frame');
    const image = frame.querySelector('img');
    if (!image) return;
    const finish = () => {
        frame.classList.remove('is-loading');
        if (image.naturalWidth) {
            sampleAmbient(viewer, image);
        } else {
            image.hidden = true;
            frame.querySelector('.viewer-error').hidden = false;
        }
    };
    if (image.complete) return finish();
    frame.classList.add('is-loading');
    if (frame.style.getPropertyValue('--placeholder')) frame.classList.add('has-placeholder');
    image.addEventListener('load', finish, {once: true});
    image.addEventListener('error', finish, {once: true});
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
    const update = () => { trigger.hidden = image.complete && !image.naturalWidth; trigger.disabled = !image.naturalWidth; };
    image.addEventListener('load', update, {once: true});
    image.addEventListener('error', update, {once: true});
    update();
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

    initImage(viewer);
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
    const desktop = matchMedia('(min-width: 780px)');
    viewer.addEventListener('click', e => {
        if (!desktop.matches && info.open && !info.contains(e.target)) info.open = false;
    });

    viewer.addEventListener('focusin', e => {
        if (!desktop.matches && !info.contains(e.target)) info.open = false;
        if (!downloads.contains(e.target)) downloads.open = false;
    });

    function step(delta) {
        viewer.querySelector(`[data-step="${delta}"]`)?.click();
    }
    const gestures = initViewerGestures(viewer, step);
    const lifecycle = new AbortController();
    const {signal} = lifecycle;
    signal.addEventListener('abort', gestures.destroy);
    initStrip(viewer, signal);
    initControls(viewer, signal);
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
    function stop() {
        pending?.abort();
        viewer.removeAttribute('aria-busy');
    }
    document.addEventListener('fullscreenchange', stop, {signal: lifecycle.signal});
    window.addEventListener('pagehide', stop, {signal: lifecycle.signal});
    viewer.addEventListener('click', async event => {
        const link = event.target.closest('[data-step], [data-delta]');
        if (link?.hasAttribute('aria-current')) stop();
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
            const fragment = page.querySelector('.vs-viewer');
            if (!fragment) throw Error('Missing viewer');
            if (signal.aborted) return;
            // Images in a DOMParser document are inert. Decode the authorized
            // preview in the live document before starting the slide.
            const next = document.importNode(fragment, true);
            const image = next.querySelector('.library-stage__frame img');
            if (image) await Promise.race([image.decode().catch(() => {}), new Promise(r => setTimeout(r, 500))]);
            if (signal.aborted || !viewer.isConnected) return;
            const keepPanel = viewer.querySelector('.viewer-info').open;
            const change = () => {
                if (signal.aborted) return;
                history.replaceState(history.state, '', link.href);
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
