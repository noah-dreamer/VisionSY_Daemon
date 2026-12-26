import { probeIntranet } from './intranet-probe';
import { initViewerGestures } from './viewer-gestures';

function initStrip(viewer) {
    const strip = viewer.querySelector('.vs-strip');
    if (!strip) return;

    const current = strip.querySelector('[aria-current]');
    new ResizeObserver(() => {
        strip.scrollLeft = current.offsetLeft - (strip.clientWidth - current.clientWidth) / 2;
    }).observe(strip);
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
    window.addEventListener('pageshow', show);
    show();
}

function initFullscreen(viewer) {
    const button = viewer.querySelector('[data-fullscreen]');
    if (!document.fullscreenEnabled || !viewer.requestFullscreen) return;
    button.hidden = false;
    document.addEventListener('fullscreenchange', () => {
        const active = document.fullscreenElement === viewer;
        const label = active ? '退出全屏' : '全屏';
        button.setAttribute('aria-pressed', String(active));
        button.setAttribute('aria-label', label);
        button.title = label + ' (F)';
    });
    button.addEventListener('click', async () => {
        try {
            if (document.fullscreenElement) await document.exitFullscreen();
            else await viewer.requestFullscreen();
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

function initDownloads(viewer) {
    const menu = viewer.querySelector('.viewer-download');
    document.addEventListener('click', e => {
        if (!menu.contains(e.target) || e.target.closest('a')) menu.open = false;
    });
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

    const info = viewer.querySelector('.viewer-info');
    const close = viewer.querySelector('[data-info-close]');
    const downloads = viewer.querySelector('.viewer-download');
    const dialog = viewer.querySelector('#media-lightbox');
    function dismiss(details) {
        details.open = false;
        details.querySelector('summary').focus();
    }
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
    initStrip(viewer);
    initFullscreen(viewer);
    initDownloads(viewer);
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
    });
}
