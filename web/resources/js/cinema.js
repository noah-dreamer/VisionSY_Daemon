// Native horizontal scrolling remains available with or without these controls.
function bindRail(rail) {
    const section = rail.closest('section');
    const previous = section.querySelector('[data-rail-prev]');
    const next = section.querySelector('[data-rail-next]');
    const stops = () => {
        const offset = rail.firstElementChild.getBoundingClientRect().left;
        return [...rail.children].map(item => item.getBoundingClientRect().left - offset);
    };
    const update = () => {
        const end = rail.scrollWidth - rail.clientWidth;
        previous.hidden = next.hidden = end <= 1;
        previous.disabled = rail.scrollLeft < 1;
        next.disabled = rail.scrollLeft >= end - 1;
    };
    function move(forward) {
        const points = stops();
        const left = forward ? points.find(x => x > rail.scrollLeft + 2)
            : points.reverse().find(x => x < rail.scrollLeft - 2);
        rail.scrollTo({left: left ?? (forward ? rail.scrollWidth : 0),
            behavior:matchMedia('(prefers-reduced-motion:reduce)').matches ? 'instant' : 'smooth'});
    }
    previous.onclick = () => move(false);
    next.onclick = () => move(true);
    rail.addEventListener('keydown', event => {
        if (!['ArrowLeft','ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        if (event.target === rail) move(event.key === 'ArrowRight');
        else {
            const link = event.target.closest('a');
            const item = event.key === 'ArrowRight' ? link?.nextElementSibling : link?.previousElementSibling;
            item?.focus();
        }
    });
    rail.addEventListener('scroll', update, {passive:true});
    new ResizeObserver(update).observe(rail);
    update();
}

export function initCinema() {
    const guide = document.querySelector('.guide-list');
    if (guide) {
        const open = () => guide.showModal();
        document.querySelectorAll('[data-guide-open]').forEach(el => el.addEventListener('click', open));
        guide.addEventListener('click', e => {
            const box = guide.getBoundingClientRect();
            if (e.target === guide && (e.clientX < box.left || e.clientX > box.right || e.clientY < box.top || e.clientY > box.bottom)) guide.close();
        });
        function legacyAnchor() {
            if (location.hash === '#help' || location.hash === '#guide') {
                history.replaceState(history.state, '', location.pathname + location.search);
                open();
            }
        }
        addEventListener('hashchange', legacyAnchor);
        legacyAnchor();
    }
    document.querySelectorAll('.work-rail').forEach(bindRail);
    const stage = document.querySelector('.cinema');
    if (!stage) return;
    const films = [...stage.querySelectorAll('video')];
    const tracks = [...stage.querySelectorAll('.film-track')];
    const toggle = stage.querySelector('[data-play]');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    let current = 0, paused = reduced.matches, visible = false;

    const status = stage.querySelector('[data-play-status]');
    const elapsed = stage.querySelector('[data-elapsed]');
    const title = stage.querySelector('h1');
    function sync() {
        const video = films[current];
        const play = visible && !paused && !document.hidden;
        if (play) {
            video.muted = true;
            video.play().catch(error => {
                if (video === films[current] && error.name !== 'AbortError') {
                    if (error.name !== 'NotAllowedError') status.textContent = '视频暂时无法播放';
                    paused = true;
                    sync();
                }
            });
        } else video.pause();
        toggle.setAttribute('aria-label', paused ? '播放' : '暂停');
        toggle.querySelector('path').setAttribute('d', paused ? 'M6 4l13 8-13 8Z' : 'M8 5v14M16 5v14');
    }
    function progress() {
        const v = films[current];
        const seconds = Math.floor(v.currentTime);
        elapsed.textContent = Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
        tracks.forEach((track, i) => {
            track.setAttribute('aria-pressed', String(i === current));
            const part = i === current ? v.currentTime / v.duration || 0 : Number(i < current);
            track.firstElementChild.style.transform = 'scaleX(' + part + ')';
        });
    }
    function show(index) {
        films[current].pause();
        current = (index + films.length) % films.length;
        const v = films[current];
        v.poster = v.dataset.poster;
        v.currentTime = 0;
        films.forEach((video, i) => video.classList.toggle('live', i === current));
        status.textContent = '';
        title.textContent = v.dataset.title;
        stage.querySelector('.film-caption').textContent = v.dataset.caption;
        if (!reduced.matches) title.animate([{opacity:0,transform:'translateX(10px)'},{opacity:1,transform:'none'}],{duration:320,easing:'ease-out'});
        progress();
        sync();
    }
    films.forEach((v, i) => {
        tracks[i].onclick = () => { paused = false; show(i); };
        v.ontimeupdate = progress;
        v.onended = () => { if (i === current) show(i + 1); };
    });
    toggle.onclick = () => { paused = !paused; sync(); };
    stage.querySelector('[data-prev]')?.addEventListener('click', () => show(current - 1));
    progress();
    stage.querySelector('[data-next]')?.addEventListener('click', () => show(current + 1));
    stage.addEventListener('focusin', e => {
        if (e.target.matches(':focus-visible') && !paused) { paused = true; sync(); }
    });
    document.addEventListener('visibilitychange', sync);
    reduced.onchange = () => { if (reduced.matches) { paused = true; sync(); } };
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting && entry.intersectionRatio >= .15;
        sync();
    }, {threshold:[0,.15]}).observe(stage);
}
