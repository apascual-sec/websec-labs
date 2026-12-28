'use strict';
/**
 * Heirloom, a seed bank. This is the front desk: it reads the settings, starts a worker
 * thread for each room and passes every request to the room it is for. The two rooms that run
 * other programs (report, label) are processes of their own, started by the entrypoint, and
 * the web server sends their requests straight to them.
 *
 *   node server.js <port> < settings.json
 *
 * The settings arrive on the standard input and are read once. The front desk runs as a user
 * that cannot read the file they came from, so nothing a room can be made to open leads back
 * to them.
 */
const fs = require('fs');
const http = require('http');
const path = require('path');
const { Worker } = require('worker_threads');
const kit = require('./lib/kit');

const [port] = process.argv.slice(2);
const config = JSON.parse(fs.readFileSync(0, 'utf8'));

const HERE = ['own', 'curator', 'keyring', 'constructor', 'signpost', 'courier', 'finder', 'potting'];
const rooms = new Map();          // slug -> { worker, waiting: Map(id -> resolve), next }

function start(slug) {
  const worker = new Worker(path.join(__dirname, 'lib', 'worker.js'), {
    workerData: { slug, room: { slug, flag: config.flags[slug], secret: config.secrets[slug], urls: config.urls } },
    resourceLimits: { maxOldGenerationSizeMb: 96 },
    env: {},
  });
  const room = { worker, waiting: new Map(), next: 0 };
  worker.on('message', ({ id, reply }) => {
    const done = room.waiting.get(id);
    room.waiting.delete(id);
    if (done) {
      done(reply);
    }
  });
  const fallen = () => {
    if (rooms.get(slug) === room) {
      start(slug);                // a room that falls over gets a new world
      dismiss(room);
    }
  };
  worker.on('error', fallen);
  worker.on('exit', fallen);
  rooms.set(slug, room);
}

// Whoever was still waiting for an answer of a world that is gone is told so.
function dismiss(room) {
  for (const done of room.waiting.values()) {
    done(null);
  }
  room.waiting.clear();
}

function ask(slug, req) {
  const room = rooms.get(slug);
  return new Promise((resolve) => {
    const id = ++room.next;
    const late = setTimeout(() => {              // a room that never answers is restarted
      if (room.waiting.delete(id)) {
        resolve(null);
        if (rooms.get(slug) === room) {
          restart(slug);
        }
      }
    }, 8000);
    room.waiting.set(id, (reply) => {
      clearTimeout(late);
      resolve(reply);
    });
    room.worker.postMessage({ id, req });
  });
}

function restart(slug) {
  const old = rooms.get(slug);
  start(slug);
  dismiss(old);
  old.worker.terminate();
}

function home() {
  const tiles = kit.ROOMS.map(([slug, name, what]) => `<a class="tile" href="/${slug}/"><h2>${kit.escape(name)}</h2><p>${kit.escape(what)}</p></a>`).join('\n');
  return kit.page('', 'A seed bank', `<section class="hero">
  <p class="eyebrow">Heirloom · a seed bank run by its members</p>
  <h1>Every packet comes from somewhere.</h1>
  <p class="lead">Members save seed, swap it and write down where it came from. The site grew the same way: ten rooms, written by different members, each one a small program of its own.</p>
</section>
<section class="tiles">
${tiles}
</section>
<section class="card wide">
  <h2>How the rooms are kept apart</h2>
  <p>Each room runs in its own JavaScript world: its own objects, its own <code>Object.prototype</code>. What a room inherits, every object in that room inherits, and no other room notices. The button at the bottom of a room gives it a new world, with nobody signed in and nothing remembered.</p>
  <p>The source of each room is one file, linked at the bottom of its pages.</p>
</section>`);
}

http.createServer((incoming, outgoing) => {
  const chunks = [];
  let size = 0;
  incoming.on('data', (chunk) => {
    size += chunk.length;
    if (size <= 65536) {
      chunks.push(chunk);
    }
  });
  incoming.on('end', async () => {
    const send = (reply) => {
      try {
        outgoing.writeHead(Number.isInteger(reply.status) && reply.status >= 200 && reply.status <= 599 ? reply.status : 500, { 'cache-control': 'no-store', ...reply.headers });
        outgoing.end(String(reply.body ?? ''));
      } catch (problem) {                       // a header no server can send: the room's answer was not an answer
        outgoing.destroy();
      }
    };
    const target = new URL(incoming.url, 'http://heirloom.invalid');
    const slug = target.pathname.split('/')[1] || '';
    if (target.pathname === '/') {
      return send(kit.html(home()));
    }
    if (!rooms.has(slug)) {
      return send(kit.html(kit.page('', 'Not found', '<section class="card"><p class="eyebrow">404</p><h1>No such room</h1></section>'), 404));
    }
    const inside = target.pathname.slice(slug.length + 1) || '/';
    if (inside === '/restart' && incoming.method === 'POST') {
      restart(slug);
      return send(kit.redirect(`/${slug}/`));
    }
    if (target.pathname === '/' + slug) {
      return send(kit.redirect(`/${slug}/`));
    }
    const reply = await ask(slug, {
      method: incoming.method,
      path: inside,
      query: target.search.slice(1),
      headers: { ...incoming.headers },
      body: size <= 65536 ? Buffer.concat(chunks).toString('utf8') : '',
    });
    send(reply || kit.json({ error: 'The room fell over and has been given a new world. Try again.' }, 503));
  });
}).listen(Number(port), '127.0.0.1', () => {
  HERE.forEach(start);
  console.log(`[heirloom] front desk on 127.0.0.1:${port}, ${HERE.length} rooms`);
});
