'use strict';
/**
 * A room with a process to itself, for the two rooms that run other programs. What such a
 * room can be made to run, runs as the room's own system user, which can read the room's own
 * vault and nothing of anybody else's.
 *
 *   node exec.js <room> <port>
 */
const http = require('http');
const kit = require('./lib/kit');

const [slug, port] = process.argv.slice(2);
const answer = require('./lib/host').load(slug, { slug, urls: {} });

http.createServer((incoming, outgoing) => {
  // The restart comes first and touches nothing of the room: this room's world is its process,
  // so it ends here, and whoever started it starts it again.
  if (incoming.method === 'POST' && incoming.url.split('?')[0] === `/${slug}/restart`) {
    const leave = () => process.exit(0);
    setTimeout(leave, 400);
    try {
      incoming.resume();
      outgoing.writeHead(200, { 'content-type': 'text/html; charset=utf-8', 'cache-control': 'no-store', connection: 'close' });
      outgoing.end(`<!doctype html><meta charset="utf-8"><meta http-equiv="refresh" content="2;url=/${slug}/"><title>Restarting</title><p>The room is starting again. This page goes back to it in two seconds.</p>`, leave);
    } catch (problem) {
      leave();
    }
    return;
  }
  const chunks = [];
  let size = 0;
  incoming.on('data', (chunk) => {
    size += chunk.length;
    if (size <= 65536) {
      chunks.push(chunk);
    }
  });
  incoming.on('end', async () => {
    const target = new URL(incoming.url, 'http://heirloom.invalid');
    const inside = target.pathname.slice(slug.length + 1) || '/';
    const reply = target.pathname === '/' + slug
      ? kit.redirect(`/${slug}/`)
      : await answer({ method: incoming.method, path: inside, query: target.search.slice(1), headers: { ...incoming.headers }, body: size <= 65536 ? Buffer.concat(chunks).toString('utf8') : '' });
    try {
      outgoing.writeHead(Number.isInteger(reply.status) && reply.status >= 200 && reply.status <= 599 ? reply.status : 500, { 'cache-control': 'no-store', ...reply.headers });
      outgoing.end(String(reply.body ?? ''));
    } catch (problem) {                         // a header no server can send: the room's answer was not an answer
      outgoing.destroy();
    }
  });
}).listen(Number(port), '127.0.0.1', () => console.log(`[heirloom] ${slug} on 127.0.0.1:${port}`));
