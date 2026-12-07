/** Run after npm run build. Checks the actual emitted ES module in Chrome. */
import assert from 'node:assert/strict';
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import { resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';
const root = resolve(process.env.PROBE_BUILD_DIR || fileURLToPath(new URL('../public/build', import.meta.url)));
const manifest = JSON.parse(await readFile(resolve(root, 'manifest.json')));
const asset = manifest['resources/js/intranet-probe.js']?.file;
assert.ok(asset, 'Missing probe entry in build manifest');
const { chromium } = await import(process.env.PLAYWRIGHT_MODULE || 'playwright-core');
const server = createServer(async (req, res) => {
 if(req.url === '/') {res.setHeader('Content-Type','text/html');res.end('<!doctype html><title>Probe build check</title>');return;}
 const path = resolve(root, '.' + new URL(req.url, 'http://localhost').pathname);
 if(!path.startsWith(root + sep)) {res.writeHead(404).end();return;}
 try {res.setHeader('Content-Type','text/javascript');res.end(await readFile(path));} catch {res.writeHead(404).end();}
});
server.listen(0,'127.0.0.1');await new Promise(r=>server.once('listening',r));
let browser;
try {
 browser=await chromium.launch({executablePath:process.env.CHROME_BIN || '/usr/bin/google-chrome',headless:true,args:['--no-sandbox','--disable-dev-shm-usage']});
 const page=await browser.newPage();await page.goto(`http://127.0.0.1:${server.address().port}`);
 const result=await page.evaluate(async asset=>{
  const module=await import('/'+asset);
  if(typeof module.probeIntranet!=='function' || typeof module.resetProbeCache!=='function' || typeof module.getIntranetProof!=='function')return false;
  module.resetProbeCache();return await module.probeIntranet()===false;
 },asset);
 assert.equal(result,true,'Built entry must export callable probeIntranet and resetProbeCache');
 console.log('PASS actual production build module imports and runs in Chrome');
} finally {await browser?.close();server.closeAllConnections();await new Promise(r=>server.close(r));}
