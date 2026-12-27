/**
 * Media-library listing position restoration.
 *
 * Goal: after a user opens a resource from the middle of a library listing and
 * later presses the detail page's explicit "返回浏览结果" link
 * ([data-media-library-back]), put the same card back at the same viewport
 * offset and return keyboard focus to the link that was used.
 *
 * Properties:
 * - A plain primary click on a card link records the card's viewport offset in
 *   sessionStorage, keyed by the full listing URL and the resource id.
 * - Only a plain primary click on the explicit back link arms a one-shot
 *   pending marker. Normal browser back/forward is never intercepted.
 * - The marker is consumed exactly once when the listing is shown (including
 *   bfcache restores). Repeated loads of the listing therefore stay at the top.
 * - Everything is best-effort: sessionStorage failures simply disable the
 *   feature, and modified/new-tab/external navigations are left untouched.
 */

const POSITION_PREFIX = 'visionsy:library-position:v1';
const PENDING_PREFIX = 'visionsy:library-position:pending:v1';

// The saved card position lives for the browsing session, but keep a sanity
// limit so a very old record cannot move a listing unexpectedly.
const POSITION_MAX_AGE = 24 * 60 * 60 * 1000;
// The pending marker only bridges the detail -> listing navigation.
const PENDING_MAX_AGE = 10 * 60 * 1000;

const CARD_SELECTOR = '[data-media-library-card]';
const CARD_LINK_SELECTOR = '[data-media-library-card-link]';
const BACK_LINK_SELECTOR = '[data-media-library-back]';

let initialised = false;

function readStorage(key) {
    try {
        return window.sessionStorage.getItem(key);
    } catch (error) {
        return null;
    }
}

function writeStorage(key, value) {
    try {
        window.sessionStorage.setItem(key, value);
        return true;
    } catch (error) {
        return false;
    }
}

function removeStorage(key) {
    try {
        window.sessionStorage.removeItem(key);
    } catch (error) {
        // Storage unavailable: nothing to clean up.
    }
}

function readJson(key) {
    const raw = readStorage(key);

    if (!raw) return null;

    try {
        const value = JSON.parse(raw);

        return value && typeof value === 'object' ? value : null;
    } catch (error) {
        return null;
    }
}

function writeJson(key, value) {
    try {
        return writeStorage(key, JSON.stringify(value));
    } catch (error) {
        return false;
    }
}

/**
 * Normalize a listing URL so the URL recorded on the listing matches the URL
 * carried by return_to (query order, trailing slashes, repeated/empty query
 * values, and fragments must not create two different storage keys).
 *
 * Returns an absolute same-origin URL string, or null for external/invalid
 * values.
 */
function normalizeListingUrl(value) {
    if (!value) return null;

    try {
        const url = new URL(value, window.location.href);

        if (url.origin !== window.location.origin) {
            return null;
        }

        let pathname = url.pathname.replace(/\/+$/, '');

        if (pathname === '') {
            pathname = '/';
        }

        // Last value wins for repeated keys (PHP's query parsing behaves the
        // same way), and empty values carry no listing state.
        const values = new Map();

        url.searchParams.forEach((paramValue, paramName) => {
            if (paramValue !== '') {
                values.set(paramName, paramValue);
            }
        });

        const names = Array.from(values.keys()).sort();
        const search = new URLSearchParams();

        names.forEach((paramName) => {
            search.append(paramName, values.get(paramName));
        });

        const query = search.toString();

        return `${url.origin}${pathname}${query ? `?${query}` : ''}`;
    } catch (error) {
        return null;
    }
}

function positionKey(listUrl, resourceId) {
    return `${POSITION_PREFIX}|${encodeURIComponent(listUrl)}|${encodeURIComponent(resourceId)}`;
}

function pendingKey(listUrl) {
    return `${PENDING_PREFIX}|${encodeURIComponent(listUrl)}`;
}

function resourceIdOfCard(card) {
    const value = card.dataset.mediaLibraryResourceId
        || card.getAttribute('data-resource-id');

    if (value) return String(value);

    // Defensive fallback for cards rendered before the data attribute was
    // introduced: /media/{resource}?return_to=...
    const link = card.querySelector('a[href]');

    if (!link) return '';

    try {
        const match = new URL(link.href, window.location.href).pathname.match(/\/media\/([0-9]+)(?:\/|$)/);

        return match ? match[1] : '';
    } catch (error) {
        return '';
    }
}

function resourceIdOfDetailPage() {
    // The detail route is /media/{resource}; skip gallery/action paths.
    const match = window.location.pathname.match(/\/media\/([0-9]+)\/?$/);

    return match ? match[1] : '';
}

function findCard(resourceId) {
    const cards = document.querySelectorAll(CARD_SELECTOR);

    for (let index = 0; index < cards.length; index += 1) {
        if (String(cards[index].dataset.mediaLibraryResourceId
            || cards[index].getAttribute('data-resource-id')
            || '') === String(resourceId)) {
            return cards[index];
        }
    }

    return null;
}

function focusCardLink(card, role) {
    const links = card.querySelectorAll(CARD_LINK_SELECTOR);
    let target = null;

    for (let index = 0; index < links.length; index += 1) {
        if (role && links[index].getAttribute('data-media-library-card-link') === role) {
            target = links[index];
            break;
        }
    }

    if (!target && links.length) {
        target = links[0];
    }

    if (!target) {
        target = card.querySelector('a[href]');
    }

    if (!target) return;

    try {
        target.focus({ preventScroll: true });
    } catch (error) {
        target.focus();
    }
}

function scrollCardToViewport(card, viewportTop) {
    const rect = card.getBoundingClientRect();
    const delta = rect.top - viewportTop;

    // Sub-pixel differences do not need another scroll.
    if (Math.abs(delta) < 1) return;

    window.scrollTo({
        top: Math.max(0, window.scrollY + delta),
        left: window.scrollX,
        behavior: 'auto',
    });
}

function stopWhenUserTakesOver(stop) {
    const events = ['wheel', 'touchstart', 'pointerdown', 'keydown'];
    const listeners = events.map((eventName) => {
        const listener = () => stop();
        window.addEventListener(eventName, listener, { passive: true, capture: true, once: true });

        return [eventName, listener];
    });

    return () => {
        listeners.forEach(([eventName, listener]) => {
            window.removeEventListener(eventName, listener, { capture: true });
        });
    };
}

/**
 * Restore once, then keep correcting for layout shifts caused by lazy images,
 * web fonts, and viewport width changes until the user starts interacting.
 */
function scheduleRestore(position) {
    let stopped = false;
    let attempts = 0;
    let retryFrame = 0;
    let removeInteractionListeners = () => {};
    const timers = [];

    const stop = () => {
        if (stopped) return;

        stopped = true;
        timers.forEach((timer) => window.clearTimeout(timer));
        window.cancelAnimationFrame(retryFrame);
        removeInteractionListeners();
        window.removeEventListener('load', onLoad);
        window.removeEventListener('resize', onResize);
    };

    const apply = (withFocus) => {
        if (stopped) return;

        const card = findCard(position.resourceId);

        if (!card) {
            // Cards are server-rendered, but allow a few frames for any
            // client-side layout/paint work before falling back.
            if (attempts < 12) {
                if (!retryFrame) {
                    attempts += 1;
                    retryFrame = window.requestAnimationFrame(() => {
                        retryFrame = 0;
                        apply(withFocus);
                    });
                }
            } else {
                window.scrollTo({
                    top: Math.max(0, position.scrollY),
                    left: window.scrollX,
                    behavior: 'auto',
                });
                stop();
            }

            return;
        }

        if (retryFrame) {
            window.cancelAnimationFrame(retryFrame);
            retryFrame = 0;
        }

        if (withFocus) {
            focusCardLink(card, position.linkRole);
        }

        scrollCardToViewport(card, position.viewportTop);
    };

    function onLoad() {
        apply(false);
    }

    let resizeFrame = 0;

    function onResize() {
        if (stopped) return;
        window.cancelAnimationFrame(resizeFrame);
        resizeFrame = window.requestAnimationFrame(() => apply(false));
    }

    removeInteractionListeners = stopWhenUserTakesOver(stop);

    // Widths were set by initCollection. Scroll before the incoming transition
    // snapshots this page, then restore focus without moving the viewport.
    apply(false);
    const cover = findCard(position.resourceId)?.querySelector('img');
    if (cover) {
        cover.loading = 'eager';
        cover.fetchPriority = 'high';
        cover.classList.remove('loading');
    }
    const transition = document.activeViewTransition;
    if (transition) transition.finished.then(() => apply(true), () => apply(true));
    else window.requestAnimationFrame(() => apply(true));

    window.addEventListener('load', onLoad, { once: true });
    window.addEventListener('resize', onResize, { passive: true });

    if (document.fonts && typeof document.fonts.ready?.then === 'function') {
        document.fonts.ready.then(() => apply(false)).catch(() => {});
    }

    // Late layout changes (lazy images finishing, browser scroll restoration)
    // settle quickly; bounded so we never fight a user for long.
    timers.push(window.setTimeout(() => apply(false), 120));
    timers.push(window.setTimeout(() => apply(false), 450));
    timers.push(window.setTimeout(stop, 4000));
}

function consumePendingRestore() {
    const listUrl = normalizeListingUrl(window.location.href);

    if (!listUrl) return;

    const key = pendingKey(listUrl);
    const pending = readJson(key);

    if (!pending) return;

    // Consume before doing anything else: even an invalid or stale marker must
    // not survive a reload and move the listing later.
    removeStorage(key);

    if (Date.now() - Number(pending.savedAt || 0) > PENDING_MAX_AGE) return;

    const resourceId = String(pending.resourceId || '');

    if (!resourceId) return;

    const position = readJson(positionKey(listUrl, resourceId));

    if (!position || String(position.resourceId || '') !== resourceId) return;

    if (Date.now() - Number(position.savedAt || 0) > POSITION_MAX_AGE) {
        removeStorage(positionKey(listUrl, resourceId));

        return;
    }

    if (!Number.isFinite(Number(position.viewportTop))) return;

    scheduleRestore({
        resourceId,
        viewportTop: Number(position.viewportTop),
        scrollY: Number.isFinite(Number(position.scrollY)) ? Number(position.scrollY) : 0,
        linkRole: typeof position.linkRole === 'string' ? position.linkRole : '',
    });
}

/**
 * The card link already carries the exact listing URL that the detail page's
 * back link will use (return_to). Prefer it over window.location.href so the
 * position survives URL fields that LibraryNavigation deliberately drops from
 * return_to.
 */
function listingUrlOfCardLink(link) {
    try {
        const linkUrl = new URL(link.href, window.location.href);
        const returnTo = linkUrl.searchParams.get('return_to');

        if (returnTo) {
            const normalized = normalizeListingUrl(returnTo);

            if (normalized) return normalized;
        }
    } catch (error) {
        // Fall through to the current location.
    }

    return normalizeListingUrl(window.location.href);
}

function rememberCardPosition(link) {
    const card = link.closest(CARD_SELECTOR);

    if (!card) return;

    const resourceId = resourceIdOfCard(card);

    if (!resourceId) return;

    const listUrl = listingUrlOfCardLink(link);

    if (!listUrl) return;

    const rect = card.getBoundingClientRect();

    writeJson(positionKey(listUrl, resourceId), {
        resourceId,
        viewportTop: rect.top,
        scrollY: window.scrollY,
        linkRole: link.getAttribute('data-media-library-card-link') || '',
        savedAt: Date.now(),
    });
}

function armRestoreFromBackLink(link) {
    const listUrl = normalizeListingUrl(link.href);

    if (!listUrl) return;

    const resourceId = resourceIdOfDetailPage();

    if (!resourceId) return;

    // A viewer may have advanced to another item or page. Anchor the current
    // photo at the same height as the thumbnail that opened the viewer.
    const position = readJson(positionKey(listUrl, resourceId));
    if (!position || Date.now() - position.savedAt > POSITION_MAX_AGE) {
        writeJson(positionKey(listUrl, resourceId), {
            resourceId, viewportTop: 100, linkRole: 'cover', savedAt: Date.now(),
        });
    }

    // The marker is what makes the restore explicit. It is written only when
    // the user actually activates the back link with an unmodified primary
    // click, and it is consumed once by consumePendingRestore().
    writeJson(pendingKey(listUrl), {
        resourceId,
        savedAt: Date.now(),
    });
}

function handleClick(event) {
    if (event.defaultPrevented) return;

    // Leave modified clicks (new tab/window/download), non-primary buttons,
    // and external targets to the browser.
    if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    const target = event.target;

    if (!target || typeof target.closest !== 'function') return;

    const backLink = target.closest(BACK_LINK_SELECTOR);

    if (backLink) {
        if (backLink.target && backLink.target.toLowerCase() !== '_self') return;
        if (backLink.hasAttribute('download')) return;

        armRestoreFromBackLink(backLink);

        return;
    }

    const cardLink = target.closest(CARD_LINK_SELECTOR);

    if (!cardLink) return;

    if (cardLink.target && cardLink.target.toLowerCase() !== '_self') return;
    if (cardLink.hasAttribute('download')) return;

    try {
        if (new URL(cardLink.href, window.location.href).origin !== window.location.origin) {
            return;
        }
    } catch (error) {
        return;
    }

    rememberCardPosition(cardLink);
}

export function initLibraryPosition() {
    if (initialised || typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }

    initialised = true;

    document.addEventListener('click', handleClick);

    consumePendingRestore();

    // A listing restored from the back/forward cache does not fire
    // DOMContentLoaded again, but it does fire pageshow.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            consumePendingRestore();
        }
    });
}
