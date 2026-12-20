export function initCinema() {
    const stage = document.querySelector('.cinema');
    if (!stage) return;
    const films = [...stage.querySelectorAll('video')];
    const tracks = [...stage.querySelectorAll('.film-track')];
    const toggle = stage.querySelector('[data-play]');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    let current = 0, paused = reduced.matches, visible = false;

    function sync() {
        const video = films[current];
        const play = visible && !paused && !document.hidden;
        if (play) {
            video.muted = true;
            video.play().catch(error => {
                if (video === films[current] && error.name !== 'AbortError') {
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
        tracks.forEach((track, i) => {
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
        stage.querySelector('.film-kicker span').textContent = String(current + 1).padStart(2, '0');
        stage.querySelector('h1').textContent = v.dataset.title;
        stage.querySelector('em').textContent = v.dataset.subtitle;
        progress();
        sync();
    }
    films.forEach((v, i) => {
        tracks[i].onclick = () => show(i);
        v.ontimeupdate = progress;
        v.onended = () => { if (i === current) show(i + 1); };
    });
    toggle.onclick = () => { paused = !paused; sync(); };
    stage.querySelector('[data-prev]').onclick = () => show(current - 1);
    stage.querySelector('[data-next]').onclick = () => show(current + 1);
    document.addEventListener('visibilitychange', sync);
    reduced.onchange = () => { if (reduced.matches) { paused = true; sync(); } };
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        sync();
    }).observe(stage);
}
