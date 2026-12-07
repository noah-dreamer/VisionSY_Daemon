const INTRANET_PROBE_URL = document.querySelector('meta[name="intranet-probe-url"]')?.content || '';
const INTRANET_PROBE_TIMEOUT_MS = 900;
const INTRANET_PROOF_TIMEOUT_MS = 5000;
const INTRANET_CHALLENGE_PATTERN = /^[0-9a-f]{64}$/i;

let _probeCache = null;

// Declare the destination address space for current browsers' local-network permission.
function targetAddressSpace(url) {
    const host = new URL(url).hostname;
    return host === 'localhost' || host.endsWith('.localhost') || host === '[::1]' || /^127\./.test(host)
        ? 'loopback' : 'local';
}

export async function probeIntranet() {
    if (_probeCache !== null) return _probeCache;
    if (!INTRANET_PROBE_URL) {
        _probeCache = false;
        return false;
    }
    try {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), INTRANET_PROBE_TIMEOUT_MS);
        const res = await fetch(INTRANET_PROBE_URL, {
            mode: 'cors',
            credentials: 'omit',
            cache: 'no-store',
            targetAddressSpace: targetAddressSpace(INTRANET_PROBE_URL),
            signal: controller.signal,
        });
        clearTimeout(timer);
        _probeCache = res.ok;
    } catch {
        _probeCache = false;
    }
    return _probeCache;
}

export function resetProbeCache() {
    _probeCache = null;
}

function isProofForChallenge(proof, challenge) {
    if (typeof proof !== 'string') return false;
    const parts = proof.split('.');
    return parts.length === 3
        && parts.every((part) => part.length > 0)
        && parts[0].toLowerCase() === challenge.toLowerCase();
}

export async function getIntranetProof(challenge) {
    if (typeof challenge !== 'string' || !INTRANET_CHALLENGE_PATTERN.test(challenge)) return null;
    if (!INTRANET_PROBE_URL) return null;

    let proofUrl;
    try {
        proofUrl = new URL('/proof', INTRANET_PROBE_URL);
    } catch {
        return null;
    }
    proofUrl.searchParams.set('challenge', challenge);

    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), INTRANET_PROOF_TIMEOUT_MS);
    try {
        const res = await fetch(proofUrl.toString(), {
            method: 'GET',
            mode: 'cors',
            credentials: 'omit',
            cache: 'no-store',
            targetAddressSpace: targetAddressSpace(proofUrl),
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });
        if (!res.ok) return null;

        const body = await res.json();
        const proof = typeof body === 'string'
            ? body
            : (body && typeof body.proof === 'string' ? body.proof : null);

        return isProofForChallenge(proof, challenge) ? proof : null;
    } catch {
        return null;
    } finally {
        clearTimeout(timer);
    }
}
