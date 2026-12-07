import {createServer} from 'node:http';
import {createHmac} from 'node:crypto';
import {pathToFileURL} from 'node:url';

export function createProbeServer(options = {}) {
  const {secret, allowedOrigins} = options || {};
  if (typeof secret !== 'string' || secret.length < 32 ||
      !Array.isArray(allowedOrigins) || allowedOrigins.length === 0 ||
      allowedOrigins.some(origin => {try {const u=new URL(origin);return !['http:','https:'].includes(u.protocol)||u.origin!==origin;}catch{return true;}})) {
    throw new Error('Invalid probe configuration');
  }
  const origins = new Set(allowedOrigins);
  return createServer((req, res) => {
    const origin = req.headers.origin;
    const trusted = typeof origin === 'string' && origins.has(origin);
    res.setHeader('Cache-Control', 'no-store');
    res.setHeader('Vary', 'Origin');
    if (trusted) {
      res.setHeader('Access-Control-Allow-Origin', origin);
      res.setHeader('Access-Control-Allow-Private-Network', 'true');
    }
    let url;
    try {url=new URL(req.url || '/', 'http://probe.invalid');}catch{return res.writeHead(400).end();}
    const {pathname,searchParams}=url;
    if (req.method === 'OPTIONS') {
      if (!trusted) return res.writeHead(403).end();
      if (pathname !== '/' && pathname !== '/proof') return res.writeHead(404).end();
      if (req.headers['access-control-request-method'] &&
          req.headers['access-control-request-method'] !== 'GET') {
        return res.writeHead(405, {Allow: 'GET'}).end();
      }
      res.setHeader('Allow', 'GET');
      res.setHeader('Access-Control-Allow-Methods', 'GET');
      return res.writeHead(204).end();
    }
    if (pathname === '/') {
      if (req.method !== 'GET') return res.writeHead(405, {Allow: 'GET'}).end();
      return res.writeHead(204).end();
    }
    if (pathname !== '/proof') return res.writeHead(404).end();
    if (req.method !== 'GET') return res.writeHead(405, {Allow: 'GET'}).end();
    if (!trusted) return res.writeHead(403).end();
    const challenge = searchParams.get('challenge');
    if (!/^[0-9a-f]{64}$/i.test(challenge || '')) return res.writeHead(422).end();
    const expires = Math.floor(Date.now() / 1000) + 60;
    const signature = createHmac('sha256', secret)
      .update(`${challenge}.${expires}`).digest('hex');
    res.setHeader('Content-Type', 'application/json');
    return res.writeHead(200).end(JSON.stringify({
      proof: `${challenge}.${expires}.${signature}`
    }));
  });
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  const server = createProbeServer({
    secret: process.env.INTRANET_PROBE_SECRET || '',
    allowedOrigins: (process.env.PROBE_ALLOWED_ORIGINS || '')
      .split(',').map(origin => origin.trim()).filter(Boolean)
  });
  server.listen(Number(process.env.PORT || 8099), '0.0.0.0');
  process.on('SIGTERM', () => server.close(() => process.exit(0)));
}
