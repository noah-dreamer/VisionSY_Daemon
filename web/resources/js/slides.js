// The strip is the server's ordered, authorized result set. Offset remains
// relative to the displayed photo until the next response is committed.
export function bindSlides(viewer, lifecycle, mount) {
    const {signal} = lifecycle;
    const strip = [...viewer.querySelectorAll('[data-delta]')];
    let pending, offset = 0;
    function cancel() {
        pending?.abort();
        offset = 0;
        viewer.removeAttribute('aria-busy');
    }
    window.addEventListener('pagehide', cancel, {signal});
    window.addEventListener('popstate', () => {
        const target = strip.find(a => a.pathname === location.pathname);
        if (!target) return location.reload();
        load(target, true);
    }, {signal});

    async function load(link, restore = false) {
        cancel();
        offset = Number(link.dataset.delta);
        if (!offset) return;
        const controller = pending = new AbortController();
        const aborted = () => controller.signal.aborted || signal.aborted || !viewer.isConnected;
        viewer.setAttribute('aria-busy', 'true');
        try {
            const result = await fetch(link.href, {signal:controller.signal, mode:'same-origin', cache:'no-store'});
            if (result.redirected || !result.ok) throw Error('Navigation required');
            const page = new DOMParser().parseFromString(await result.text(), 'text/html');
            const fragment = page.querySelector('.vs-viewer');
            if (!fragment) throw Error('Missing viewer');
            if (aborted()) return;
            const next = document.importNode(fragment, true);
            const image = next.querySelector('.library-stage__frame img');
            if (image) await Promise.race([image.decode().catch(() => {}), new Promise(r => setTimeout(r, 420))]);
            if (aborted()) return;

            const change = () => {
                if (aborted()) return;
                const keepPanel = viewer.querySelector('.viewer-info').open;
                if (!restore) history.pushState(null, '', link.href);
                document.title = page.title;
                lifecycle.abort();
                viewer.replaceWith(next);
                next.querySelector('.viewer-info').open = keepPanel;
                mount();
            };
            if (!document.startViewTransition || matchMedia('(prefers-reduced-motion:reduce)').matches) return change();
            const transition = document.startViewTransition(change);
            transition.types?.add(offset > 0 ? 'viewer-next' : 'viewer-previous');
            // A later keystroke may legitimately skip the previous animation.
            transition.ready.catch(() => {});
            await transition.updateCallbackDone;
        } catch {
            if (!aborted()) location.assign(link.href);
        }
    }

    function step(direction) {
        const target = strip.find(a => Number(a.dataset.delta) === offset + direction);
        if (target) load(target);
    }
    viewer.addEventListener('click', e => {
        const link = e.target.closest('[data-step],[data-delta]');
        if (!link || e.button || e.metaKey || e.altKey || e.shiftKey || e.ctrlKey || link.origin !== location.origin) return;
        e.preventDefault();
        if (link.hasAttribute('data-step')) step(Number(link.dataset.step));
        else load(link);
    });
    return step;
}
