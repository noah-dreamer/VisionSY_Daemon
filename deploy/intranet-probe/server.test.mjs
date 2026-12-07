import test from 'node:test';
import assert from 'node:assert/strict';
import {createHmac} from 'node:crypto';
import {createProbeServer} from './server.mjs';
test('LAN probe requires configuration and issues short-lived proof only to allowed site origin',async()=>{
 assert.throws(()=>createProbeServer({secret:'short',allowedOrigins:[]}));
 assert.throws(()=>createProbeServer({secret:'x'.repeat(32),allowedOrigins:['https://example.test/path']}));
 const secret='local-unit-probe-secret-do-not-deploy',origin='http://127.0.0.1:18080';
 const server=createProbeServer({secret,allowedOrigins:[origin]});server.listen(0,'127.0.0.1');await new Promise(r=>server.once('listening',r));
 const base=`http://127.0.0.1:${server.address().port}`;
 try{
  assert.equal((await fetch(base)).status,204);
  assert.equal((await fetch(base+'/proof?challenge='+('a'.repeat(64)))).status,403);
  assert.equal((await fetch(base+'/proof?challenge=short',{headers:{Origin:origin}})).status,422);
  const r=await fetch(base+'/proof?challenge='+('a'.repeat(64)),{headers:{Origin:origin}});assert.equal(r.status,200);assert.equal(r.headers.get('cache-control'),'no-store');assert.equal(r.headers.get('access-control-allow-origin'),origin);
  const {proof}=await r.json();const[nonce,expiry,mac]=proof.split('.');assert.equal(nonce,'a'.repeat(64));assert.ok(+expiry>Date.now()/1000&&+expiry<Date.now()/1000+61);assert.equal(mac,createHmac('sha256',secret).update(nonce+'.'+expiry).digest('hex'));
  const preflight=await fetch(base+'/proof',{method:'OPTIONS',headers:{Origin:origin,'Access-Control-Request-Method':'GET','Access-Control-Request-Private-Network':'true'}});assert.equal(preflight.status,204);assert.equal(preflight.headers.get('access-control-allow-private-network'),'true');
  assert.equal((await fetch(base+'/proof',{method:'POST',headers:{Origin:origin}})).status,405);
 }finally{server.closeAllConnections();await new Promise(r=>server.close(r));}
});
